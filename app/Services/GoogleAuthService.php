<?php

declare(strict_types=1);

namespace App\Services;

use App\DTOs\GoogleAuthDTO;
use App\DTOs\LoginDTO;
use App\Enums\LoginLogStatus;
use App\Enums\RoleEnum;
use App\Exceptions\AuthException;
use App\Models\User;
use App\Repositories\Contracts\OrganizationRepositoryInterface;
use App\Repositories\Contracts\UserRepositoryInterface;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use Laravel\Sanctum\NewAccessToken;

class GoogleAuthService
{
    public function __construct(
        private readonly UserRepositoryInterface $userRepository,
        private readonly OrganizationRepositoryInterface $organizationRepository,
        private readonly OrganizerSubscriptionService $subscriptionService,
        private readonly DeviceService $deviceService,
        private readonly LoginHistoryService $loginHistoryService,
    ) {}

    public function isWebOAuthConfigured(): bool
    {
        return ! empty(config('services.google.client_id'))
            && ! empty(config('services.google.client_secret'));
    }

    /**
     * Authenticate an existing portal user or register a new Player/Organizer via Google.
     *
     * @throws AuthException
     */
    public function authenticatePortalUser(GoogleAuthDTO $dto): User
    {
        if ($dto->googleId === '' || $dto->email === '') {
            throw AuthException::googleAuthFailed('Google account did not return a valid email address.');
        }

        if (! $dto->emailVerified) {
            throw AuthException::googleAuthFailed('Your Google email address must be verified before signing in.');
        }

        $existing = $this->userRepository->findByGoogleIdOrEmail($dto->googleId, $dto->email);

        if ($existing !== null) {
            return $this->handleExistingUser($existing, $dto);
        }

        return $this->registerNewGoogleUser($dto);
    }

    /**
     * Verify a mobile Google ID token and issue a Sanctum Bearer token.
     *
     * @param array<string, mixed> $deviceData
     * @throws AuthException
     */
    public function loginWithIdToken(
        string $idToken,
        RoleEnum $role,
        array $deviceData,
        string $ipAddress,
        string $userAgent,
    ): NewAccessToken {
        $claims = $this->verifyGoogleIdToken($idToken);
        $dto    = GoogleAuthDTO::fromTokenClaims($claims, $role, $deviceData);
        $user   = $this->authenticatePortalUser($dto);

        $loginMetaDto = new LoginDTO(
            identifier: $user->email,
            password:   '',
            isEmail:    true,
            deviceId:   $dto->deviceId,
            deviceName: $dto->deviceName,
            platform:   $dto->platform,
            appVersion: $dto->appVersion,
            osVersion:  $dto->osVersion,
            fcmToken:   $dto->fcmToken,
        );

        return DB::transaction(function () use ($user, $loginMetaDto, $ipAddress, $userAgent): NewAccessToken {
            $user->resetFailedAttempts();
            $user->update(['last_login_at' => now()]);

            if (config('auth.single_device_login', false)) {
                $user->tokens()->delete();
            }

            $expiresAt = now()->addDays((int) (config('sanctum.expiration') ?? 30));
            $token = $user->createToken(
                name:      $loginMetaDto->deviceName ?? 'mobile',
                expiresAt: $expiresAt,
            );

            $this->deviceService->upsert($user, $loginMetaDto);
            $this->loginHistoryService->log($user, $loginMetaDto, $ipAddress, $userAgent, LoginLogStatus::Success);

            Log::info('Mobile Google user authenticated', [
                'user_id'  => $user->id,
                'platform' => $loginMetaDto->platform,
            ]);

            return $token;
        });
    }

    /**
     * @return array<string, mixed>
     * @throws AuthException
     */
    private function verifyGoogleIdToken(string $idToken): array
    {
        $allowedAudiences = array_values(array_filter([
            (string) config('services.google.client_id', ''),
            (string) config('services.google.android_client_id', ''),
        ], static fn (string $id): bool => trim($id) !== ''));

        if ($allowedAudiences === []) {
            throw AuthException::googleNotConfigured();
        }

        $url = (string) config('services.google.tokeninfo_url', 'https://oauth2.googleapis.com/tokeninfo');
        $timeout = max(3, (int) config('services.google.tokeninfo_timeout', 10));

        $response = Http::timeout($timeout)
            ->acceptJson()
            ->get($url, ['id_token' => $idToken]);

        if (! $response->successful()) {
            throw AuthException::googleAuthFailed('Invalid or expired Google ID token.');
        }

        $claims = $response->json();
        if (! is_array($claims)) {
            throw AuthException::googleAuthFailed('Unexpected response from Google token verification.');
        }

        $audience = trim((string) ($claims['aud'] ?? ''));
        if ($audience === '' || ! in_array($audience, $allowedAudiences, true)) {
            throw AuthException::googleAuthFailed('Google token audience does not match this application.');
        }

        return $claims;
    }

    /**
     * @throws AuthException
     */
    private function handleExistingUser(User $user, GoogleAuthDTO $dto): User
    {
        $this->assertAccountAccessible($user);
        $this->assertPortalRoleAllowed($user, $dto->role);

        $linked = $this->userRepository->linkGoogleAccount(
            user:        $user,
            googleId:    $dto->googleId,
            avatar:      $dto->avatar,
            verifyEmail: $dto->emailVerified,
        );

        $linked->resetFailedAttempts();
        $linked->update(['last_login_at' => now()]);

        Log::info('Existing portal user signed in via Google', [
            'user_id' => $linked->id,
            'role'    => $dto->role->value,
        ]);

        return $linked;
    }

    private function registerNewGoogleUser(GoogleAuthDTO $dto): User
    {
        $role = $dto->role === RoleEnum::Organizer ? RoleEnum::Organizer : RoleEnum::Player;

        return DB::transaction(function () use ($dto, $role): User {
            $username = $this->resolveUniqueUsername($dto->name, $dto->email);
            $user     = $this->userRepository->createGoogleUserWithRole($dto, $username, $role);

            if ($role === RoleEnum::Organizer) {
                $this->organizationRepository->createDefaultForOrganizer($user);
                $this->subscriptionService->assignFreePlan((int) $user->id);
            }

            $user->update(['last_login_at' => now()]);

            Log::info('New portal user registered via Google', [
                'user_id' => $user->id,
                'role'    => $role->value,
            ]);

            return $user;
        });
    }

    /**
     * @throws AuthException
     */
    private function assertAccountAccessible(User $user): void
    {
        if ($user->isBlocked()) {
            throw AuthException::accountBlocked();
        }

        if (! $user->isActive()) {
            throw AuthException::accountInactive();
        }

        if ($user->isLocked()) {
            throw AuthException::accountLocked($user->locked_until->toDateTimeString());
        }
    }

    /**
     * @throws AuthException
     */
    private function assertPortalRoleAllowed(User $user, RoleEnum $requestedRole): void
    {
        if ($user->hasAnyRole([RoleEnum::SuperAdmin->value, RoleEnum::Admin->value])) {
            throw AuthException::adminPortalLoginBlocked();
        }

        if (! $user->hasRole($requestedRole->value)) {
            throw AuthException::portalRoleMismatch($requestedRole->value);
        }
    }

    private function resolveUniqueUsername(string $name, string $email): string
    {
        $rawBase = Str::before($email, '@') ?: $name;
        $cleaned = preg_replace('/[^A-Za-z0-9_-]+/', '_', $rawBase) ?: 'player';
        $base    = trim(substr($cleaned, 0, 36), '_-');

        if ($base === '') {
            $base = 'player';
        }

        $candidate = $base;
        $attempt   = 0;

        while ($this->userRepository->usernameExists($candidate)) {
            $attempt++;
            $suffix    = $attempt <= 9 ? (string) random_int(10, 99) : (string) random_int(100, 9999);
            $candidate = substr($base, 0, 42) . '_' . $suffix;
        }

        return $candidate;
    }
}

