<?php

declare(strict_types=1);

namespace App\Exceptions;

use RuntimeException;

class UserSubscriptionException extends RuntimeException
{
    public static function notFound(int $subscriptionId): self
    {
        return new self("User subscription #{$subscriptionId} was not found.", 404);
    }
}

