<?php

declare(strict_types=1);

namespace App\Services;

use App\Enums\OtpPurpose;
use App\Exceptions\AuthException;
use App\Exceptions\OtpException;
use App\Models\User;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

class ForgotPasswordService
{
    private const RESET_TOKEN_TTL_MINUTES = 15;
    private const RESET_TOKEN_PREFIX      = 'pwd_reset:';

    public function __construct(private readonly OtpService $otpService) {}

    /**
     * Send a password-reset OTP to the given email.
     *
     * @throws AuthException
     */
    public function sendOtp(string $email): void
    {
        $user = $this->resolveVerifiedUser($email);

        $this->otpService->generateAndSend($user, OtpPurpose::PasswordReset);
    }

    /**
     * Verify the OTP and return a short-lived reset token.
     *
     * @throws AuthException
     * @throws OtpException
     */
    public function verifyOtp(string $email, string $otp): string
    {
        $user = $this->resolveVerifiedUser($email);

        // Reuse existing OTP verification (throws OtpException on failure)
        $this->otpService->verify($user, $otp);

        $resetToken = Str::random(64);

        Cache::put(
            self::RESET_TOKEN_PREFIX . $resetToken,
            $user->id,
            now()->addMinutes(self::RESET_TOKEN_TTL_MINUTES)
        );

        return $resetToken;
    }

    /**
     * Reset the user's password using the reset token.
     *
     * @throws AuthException
     */
    public function resetPassword(string $resetToken, string $newPassword): void
    {
        $userId = Cache::pull(self::RESET_TOKEN_PREFIX . $resetToken);

        if ($userId === null) {
            throw AuthException::invalidResetToken();
        }

        $user = User::findOrFail($userId);

        $user->update(['password' => Hash::make($newPassword)]);

        // Revoke all tokens to force re-login
        $user->tokens()->delete();
    }

    /** @throws AuthException */
    private function resolveVerifiedUser(string $email): User
    {
        $user = User::where('email', $email)->first();

        if ($user === null || ! $user->isEmailVerified()) {
            // Intentionally vague to prevent email enumeration
            throw AuthException::invalidCredentials();
        }

        return $user;
    }
}
