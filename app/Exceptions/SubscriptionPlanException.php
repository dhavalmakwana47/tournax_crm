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
}
