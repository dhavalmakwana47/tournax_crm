<?php

declare(strict_types=1);

namespace App\Exceptions;

use Exception;

class OtpException extends Exception
{
    private function __construct(string $message, private readonly int $statusCode = 422)
    {
        parent::__construct($message);
    }

    public static function invalid(): self
    {
        return new self('The OTP entered is invalid or has expired.', 422);
    }

    public static function expired(): self
    {
        return new self('The OTP has expired. Please request a new one.', 422);
    }

    public static function tooManyAttempts(): self
    {
        return new self('Too many incorrect attempts. Please request a new OTP.', 429);
    }

    public static function lockedWithWait(string $waitTime): self
    {
        return new self(
            "Too many incorrect attempts. A new OTP will be available in {$waitTime}.",
            429
        );
    }

    public static function resendCooldown(int $seconds): self
    {
        return new self(
            "Please wait {$seconds} second(s) before requesting a new OTP.",
            429
        );
    }

    public static function tooManyResends(): self
    {
        return new self('Too many resend requests. Please wait 15 minutes before trying again.', 429);
    }

    public static function attemptsRemaining(int $remaining): self
    {
        return new self("Invalid OTP. {$remaining} attempt(s) remaining.", 422);
    }

    public static function alreadyVerified(): self
    {
        return new self('This email is already verified.', 409);
    }

    public static function userNotFound(): self
    {
        return new self('No account found with this email address.', 404);
    }

    public function getStatusCode(): int
    {
        return $this->statusCode;
    }
}
