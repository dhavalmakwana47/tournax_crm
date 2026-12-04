<?php

declare(strict_types=1);

namespace App\Exceptions;

use RuntimeException;

class PlanQuotaException extends RuntimeException
{
    public function __construct(
        string $message,
        private readonly string $featureKey = 'plan_limit',
        private readonly int $statusCode = 403,
    ) {
        parent::__construct($message);
    }

    public function getFeatureKey(): string
    {
        return $this->featureKey;
    }

    public function getStatusCode(): int
    {
        return $this->statusCode;
    }
}

