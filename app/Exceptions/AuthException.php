<?php

declare(strict_types=1);

namespace App\Exceptions;

use Exception;

class AuthException extends Exception
{
    private function __construct(string $message, private readonly int $statusCode = 401)
    {
        parent::__construct($message);
    }

    public static function invalidCredentials(): self
    {
        return new self('Invalid credentials.', 401);
    }

    public static function accountInactive(): self
    {
        return new self('Your account is inactive. Please contact support.', 403);
    }

    public static function accountBlocked(): self
    {
        return new self('Your account has been blocked. Please contact support.', 403);
    }

    public static function accountLocked(string $lockedUntil): self
    {
        return new self(
            "Too many failed attempts. Account locked until {$lockedUntil}.",
            429
        );
    }

    public static function emailNotVerified(): self
    {
        return new self('Please verify your email before logging in.', 403);
    }

    public static function invalidResetToken(): self
    {
        return new self('Invalid or expired password reset token.', 422);
    }

    public static function googleNotConfigured(): self
    {
        return new self('Google Sign-In is not configured yet. Please use email login or contact support.', 503);
    }

    public static function googleAuthFailed(string $message = 'Google authentication failed. Please try again.'): self
    {
        return new self($message, 401);
    }

    public static function portalRoleMismatch(string $roleLabel): self
    {
        return new self("Your account is not registered as an {$roleLabel}. Please switch to the matching portal role.", 403);
    }

    public static function adminPortalLoginBlocked(): self
    {
        return new self('Administrator accounts cannot sign in through the portal.', 403);
    }

    public function getStatusCode(): int
    {
        return $this->statusCode;
    }
}
