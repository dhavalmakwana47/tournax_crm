<?php

declare(strict_types=1);

namespace App\Exceptions;

use RuntimeException;

class PointSystemException extends RuntimeException
{
    public function __construct(
        string $message,
        private readonly int $statusCode = 422,
        private readonly bool $warning = true,
    ) {
        parent::__construct($message);
    }

    public function getStatusCode(): int
    {
        return $this->statusCode;
    }

    public function isWarning(): bool
    {
        return $this->warning;
    }
}
