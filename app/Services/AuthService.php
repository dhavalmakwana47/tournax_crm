<?php

declare(strict_types=1);

namespace App\Services;

use App\DTOs\LoginDTO;
use App\Enums\LoginLogStatus;
use App\Exceptions\AuthException;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;
use Laravel\Sanctum\NewAccessToken;

class AuthService
{
    public function __construct(
        private readonly DeviceService       $deviceService,
        private readonly LoginHistoryService $loginHistoryService,
    ) {}

    public function logout(User $user): void
    {
        $user->currentAccessToken()->delete();

        Log::info('User logged out', ['user_id' => $user->id]);
    }

    /**
     * Attempt login and return a Sanctum token.
     *
     * @throws AuthException
     */
    public function login(LoginDTO $dto, string $ipAddress, string $userAgent): NewAccessToken
    {
        $user = $this->resolveUser($dto);

        if ($user === null) {
            $this->loginHistoryService->log(null, $dto, $ipAddress, $userAgent, LoginLogStatus::Failed);
            throw AuthException::invalidCredentials();
        }

        $this->assertAccountAccessible($user, $dto, $ipAddress, $userAgent);

        if ($user->password === null || ! Hash::check($dto->password, $user->password)) {
            $user->incrementFailedAttempts();
            $this->loginHistoryService->log($user, $dto, $ipAddress, $userAgent, LoginLogStatus::Failed);
            throw AuthException::invalidCredentials();
        }

        return DB::transaction(function () use ($user, $dto, $ipAddress, $userAgent): NewAccessToken {
            $user->resetFailedAttempts();
            $user->update(['last_login_at' => now()]);

            // Revoke previous tokens (single-device login)
            if (config('auth.single_device_login', false)) {
                $user->tokens()->delete();
            }

            $expiresAt = now()->addDays((int) (config('sanctum.expiration') ?? 30));
            $token = $user->createToken(
                name:       $dto->deviceName ?? 'mobile',
                expiresAt:  $expiresAt,
            );

            $this->deviceService->upsert($user, $dto);
            $this->loginHistoryService->log($user, $dto, $ipAddress, $userAgent, LoginLogStatus::Success);

            Log::info('User logged in', ['user_id' => $user->id, 'platform' => $dto->platform]);

            return $token;
        });
    }

    /** Resolve user by email or username. */
    private function resolveUser(LoginDTO $dto): ?User
    {
        $column = $dto->isEmail ? 'email' : 'username';

        return User::where($column, $dto->identifier)
                   ->select(['id', 'name', 'username', 'email', 'password', 'status',
                             'failed_login_attempts', 'locked_until', 'last_login_at',
                             'email_verified_at'])
                   ->first();
    }

    /**
     * Assert user account is accessible, throw AuthException otherwise.
     *
     * @throws AuthException
     */
    private function assertAccountAccessible(
        User $user,
        LoginDTO $dto,
        string $ipAddress,
        string $userAgent,
    ): void {
        if ($user->isBlocked()) {
            $this->loginHistoryService->log($user, $dto, $ipAddress, $userAgent, LoginLogStatus::Blocked);
            throw AuthException::accountBlocked();
        }

        if (! $user->isActive()) {
            $this->loginHistoryService->log($user, $dto, $ipAddress, $userAgent, LoginLogStatus::Blocked);
            throw AuthException::accountInactive();
        }

        if ($user->isLocked()) {
            $this->loginHistoryService->log($user, $dto, $ipAddress, $userAgent, LoginLogStatus::Blocked);
            throw AuthException::accountLocked($user->locked_until->toDateTimeString());
        }

        if ($user->email_verified_at === null) {
            throw AuthException::emailNotVerified();
        }
    }
}
