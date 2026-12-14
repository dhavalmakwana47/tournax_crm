<?php

declare(strict_types=1);

namespace App\Exceptions;

use RuntimeException;

class MatchSubmissionException extends RuntimeException
{
    public function __construct(string $message = '', private readonly int $statusCode = 422)
    {
        parent::__construct($message, $statusCode);
    }

    public function getStatusCode(): int
    {
        return $this->statusCode;
    }
}

