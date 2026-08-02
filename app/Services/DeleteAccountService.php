<?php

declare(strict_types=1);

namespace App\Services;

use App\Enums\OtpPurpose;
use App\Exceptions\OtpException;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class DeleteAccountService
{
    public function __construct(private readonly OtpService $otpService) {}

    public function sendOtp(User $user): void
    {
        $this->otpService->generateAndSend($user, OtpPurpose::AccountDeletion);

        Log::info('Account deletion OTP sent', ['user_id' => $user->id]);
    }

    /**
     * Verify OTP then permanently delete the user and all related tokens.
     *
     * @throws OtpException
     */
    public function deleteConfirmed(User $user, string $otp): void
    {
        $this->otpService->verify($user, $otp);

        DB::transaction(function () use ($user): void {
            $user->tokens()->delete();
            $user->emailVerification()->delete();
            $user->delete();
        });

        Log::info('Account deleted', ['user_id' => $user->id]);
    }
}
