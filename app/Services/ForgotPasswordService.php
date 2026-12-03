<?php

declare(strict_types=1);

namespace App\Services;

use App\Enums\OtpPurpose;
use App\Enums\RoleEnum;
use App\Exceptions\AuthException;
use App\Exceptions\OtpException;
use App\Models\User;
use App\Repositories\Contracts\UserRepositoryInterface;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

class ForgotPasswordService
{
    private const RESET_TOKEN_TTL_MINUTES = 15;
    private const RESET_TOKEN_PREFIX      = 'pwd_reset:';

    public function __construct(
        private readonly OtpService $otpService,
        private readonly ?UserRepositoryInterface $userRepository = null,
    ) {}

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
     * Send a password-reset OTP for Player or Organizer portal access without leaking account existence.
     */
    public function sendPortalOtp(string $email, string $role): void
    {
        $user = $this->resolveVerifiedPortalUser($email, $role);
        if ($user === null) {
            return;
        }

        $this->otpService->generateAndSend($user, OtpPurpose::PasswordReset);
    }

    /**
     * Resend a password-reset OTP for Player or Organizer portal access.
     *
     * @throws OtpException
     */
    public function resendPortalOtp(string $email, string $role): void
    {
        $user = $this->resolveVerifiedPortalUser($email, $role);
        if ($user === null) {
            return;
        }

        $this->otpService->resend($user, OtpPurpose::PasswordReset);
    }

    /**
     * Verify the portal password-reset OTP and return a short-lived reset token.
     *
     * @throws AuthException
     * @throws OtpException
     */
    public function verifyPortalOtp(string $email, string $otp, string $role): string
    {
        $user = $this->resolveVerifiedPortalUser($email, $role);
        if ($user === null) {
            throw AuthException::invalidCredentials();
        }

        return $this->issueResetTokenAfterOtp($user, $otp);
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

        return $this->issueResetTokenAfterOtp($user, $otp);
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
        $hashedPassword = Hash::make($newPassword);

        if ($this->userRepository !== null) {
            $this->userRepository->updatePassword($user, $hashedPassword);
        } else {
            $user->update(['password' => $hashedPassword]);
        }

        // Revoke all tokens to force re-login
        $user->tokens()->delete();
    }

    /** @throws OtpException */
    private function issueResetTokenAfterOtp(User $user, string $otp): string
    {
        $this->otpService->verify($user, $otp);

        $resetToken = Str::random(64);

        Cache::put(
            self::RESET_TOKEN_PREFIX . $resetToken,
            $user->id,
            now()->addMinutes(self::RESET_TOKEN_TTL_MINUTES)
        );

        return $resetToken;
    }

    private function resolveVerifiedPortalUser(string $email, string $role): ?User
    {
        $user = $this->findUserByEmail($email);
        $requiredRole = $role === 'organizer'
            ? RoleEnum::Organizer->value
            : RoleEnum::Player->value;

        if ($user === null || ! $user->isEmailVerified() || ! $user->hasRole($requiredRole)) {
            return null;
        }

        return $user;
    }

    /** @throws AuthException */
    private function resolveVerifiedUser(string $email): User
    {
        $user = $this->findUserByEmail($email);

        if ($user === null || ! $user->isEmailVerified()) {
            // Intentionally vague to prevent email enumeration
            throw AuthException::invalidCredentials();
        }

        return $user;
    }

    private function findUserByEmail(string $email): ?User
    {
        $normalized = trim(strtolower($email));

        return $this->userRepository !== null
            ? $this->userRepository->findByEmail($normalized)
            : User::where('email', $normalized)->first();
    }
}
