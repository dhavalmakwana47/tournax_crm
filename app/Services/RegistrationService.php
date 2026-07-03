<?php

declare(strict_types=1);

namespace App\Services;

use App\DTOs\RegisterDTO;
use App\Enums\RoleEnum;
use App\Exceptions\OtpException;
use App\Models\OtpConfig;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class RegistrationService
{
    public function __construct(private readonly OtpService $otpService) {}

    /**
     * Register a new user or resend OTP if the user exists but is unverified.
     *
     * @throws OtpException  when resend cooldown is active
     */
    public function register(RegisterDTO $dto): User
    {
        // Check if user already exists but hasn't verified email yet
        $existing = User::where('email', $dto->email)
            ->whereNull('email_verified_at')
            ->first();

        if ($existing !== null) {
            return $this->resendForUnverified($existing);
        }

        // Brand new registration
        $user = DB::transaction(function () use ($dto): User {
            $user = User::create([
                'name'     => $dto->name,
                'username' => $dto->username,
                'email'    => $dto->email,
                'password' => $dto->password,
                'status'   => User::STATUS_ACTIVE,
            ]);

            $role = $dto->role === 'organizer' ? RoleEnum::Organizer : RoleEnum::Player;
            $user->assignRole($role->value);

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

        // Enforce 5-minute cooldown between sends
        if ($record !== null && $record->last_sent_at !== null) {
            $secondsSinceLast = (int) $record->last_sent_at->diffInSeconds(now(), false);
            $cooldownSeconds  = OtpConfig::RESEND_COOLDOWN_MINUTES * 60;

            if ($secondsSinceLast < $cooldownSeconds) {
                $waitMinutes = (int) ceil(($cooldownSeconds - $secondsSinceLast) / 60);
                throw OtpException::lockedWithWait("{$waitMinutes} minute(s)");
            }
        }

        Log::info('Resending OTP to unverified user', ['user_id' => $user->id]);

        $this->otpService->generateAndSend($user);

        return $user;
    }
}
