<?php

declare(strict_types=1);

namespace App\Exceptions;

use Exception;

class SubscriptionPlanException extends Exception
{
    public static function notFound(string|int $id): self
    {
        return new self("Subscription plan [{$id}] not found.");
    }

    public static function hasActiveSubscriptions(string $name): self
    {
        return new self("Plan [{$name}] has active subscriptions and cannot be deleted.");
    }

    public static function planNotFound(int $id): self
    {
        return new self("Subscription plan [{$id}] not found or is inactive.");
    }

    public static function invalidSignature(): self
    {
        return new self('Payment verification failed: invalid signature.');
    }

    public static function razorpayError(string $message): self
    {
        return new self($message);
    }

    public static function freePlanNotFound(): self
    {
        return new self('Free plan is not configured. Please contact support.');
    }

    public static function oneTimeNotCancellable(): self
    {
        return new self('One-time plan purchases do not auto-renew and cannot be cancelled. Access remains active until expiration.');
    }
}
