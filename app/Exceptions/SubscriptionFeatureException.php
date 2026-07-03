<?php

declare(strict_types=1);

namespace App\Exceptions;

use Exception;

class SubscriptionFeatureException extends Exception
{
    public static function notFound(string|int $id): self
    {
        return new self("Subscription feature [{$id}] not found.");
    }
}
