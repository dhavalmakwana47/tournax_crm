<?php

declare(strict_types=1);

namespace App\Services;

use App\DTOs\RegisterDTO;
use App\Enums\RoleEnum;
use App\Exceptions\OtpException;
use App\Models\OtpConfig;
use App\Models\User;
use App\Repositories\Contracts\OrganizationRepositoryInterface;
use App\Repositories\Contracts\UserRepositoryInterface;
use App\Services\OrganizerSubscriptionService;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class RegistrationService
{
    public function __construct(
        private readonly OtpService $otpService,
        private readonly UserRepositoryInterface $userRepository,
        private readonly OrganizationRepositoryInterface $organizationRepository,
        private readonly OrganizerSubscriptionService $subscriptionService,
    ) {}

    /**
     * Register a new user or resend OTP if the user exists but is unverified.
     *
     * @throws OtpException  when resend cooldown is active
     */
    public function register(RegisterDTO $dto): User
    {
        $existing = $this->userRepository->findUnverifiedByEmail($dto->email);

        if ($existing !== null) {
            return $this->resendForUnverified($existing);
        }

        $user = DB::transaction(function () use ($dto): User {
            $role = $dto->role === 'organizer' ? RoleEnum::Organizer : RoleEnum::Player;
            $user = $this->userRepository->createUserWithRole($dto, $role);

            if ($role === RoleEnum::Organizer) {
                $this->organizationRepository->createDefaultForOrganizer($user);
                $this->subscriptionService->assignFreePlan($user->id);
            }

            Log::info('User registered', ['user_id' => $user->id, 'role' => $role->value]);

            return $user;
        });

        // Send OTP outside transaction — mail failure won't roll back user creation
        $this->otpService->generateAndSend($user);

        return $user;
    }

    /**
     * Re-send OTP to an already-created but unverified user.
     * Enforces the 5-minute resend cooldown.
     *
     * @throws OtpException
     */
    private function resendForUnverified(User $user): User
    {
        $record = $user->emailVerification;

        // Enforce cooldown between OTP sends
        if ($record !== null && $record->last_sent_at !== null) {
            $secondsSinceLast = (int) $record->last_sent_at->diffInSeconds(now(), false);
            $cooldownSeconds  = OtpConfig::RESEND_COOLDOWN_SECONDS;

            if ($secondsSinceLast < $cooldownSeconds) {
                $waitSeconds = max(1, $cooldownSeconds - $secondsSinceLast);
                throw OtpException::resendCooldown($waitSeconds);
            }
        }

        Log::info('Resending OTP to unverified user', ['user_id' => $user->id]);

        $this->otpService->generateAndSend($user);

        return $user;
    }
}
