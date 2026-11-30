<?php

declare(strict_types=1);

namespace App\Services;

use App\DTOs\RegisterDTO;
use App\Exceptions\OtpException;
use App\Models\User;
use App\Repositories\Contracts\UserRepositoryInterface;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class PortalAuthService
{
    public function __construct(
        private readonly RegistrationService $registrationService,
        private readonly OtpService $otpService,
        private readonly UserRepositoryInterface $userRepository,
    ) {}

    /**
     * @throws OtpException
     */
    public function register(RegisterDTO $dto): User
    {
        return $this->registrationService->register($dto);
    }

    /**
     * Verify a portal user's 6-digit email OTP and mark the email verified.
     *
     * @throws OtpException
     */
    public function verifyEmailOtp(string $email, string $otp): User
    {
        $user = $this->userRepository->findByEmail($email);

        if ($user === null) {
            throw OtpException::userNotFound();
        }

        if ($user->isEmailVerified()) {
            throw OtpException::alreadyVerified();
        }

        $this->otpService->verify($user, $otp);

        DB::transaction(function () use ($user): void {
            $this->userRepository->markEmailVerified($user);
        });

        Log::info('Portal user verified email via OTP', ['user_id' => $user->id]);

        return $user->refresh();
    }

    /**
     * Resend an email verification OTP to an unverified portal user.
     *
     * @throws OtpException
     */
    public function resendEmailOtp(string $email): void
    {
        $user = $this->userRepository->findByEmail($email);

        if ($user === null) {
            throw OtpException::userNotFound();
        }

        if ($user->isEmailVerified()) {
            throw OtpException::alreadyVerified();
        }

        $this->otpService->resend($user);
    }

    /**
     * Trigger a verification OTP for an unverified user attempting to log in,
     * ignoring active cooldown limits so they can still submit their existing OTP.
     */
    public function sendPendingVerificationOtp(User $user): void
    {
        try {
            $this->otpService->resend($user);
        } catch (OtpException $e) {
            Log::info('Skipped automatic portal OTP resend due to cooldown', [
                'user_id' => $user->id,
                'reason'  => $e->getMessage(),
            ]);
        }
    }
}

