<?php

declare(strict_types=1);

namespace App\Exceptions;

use RuntimeException;

class PublicPlayerNotFoundException extends RuntimeException
{
    public function __construct(string $message = 'Player profile not found.', private readonly int $statusCode = 404)
    {
        parent::__construct($message, $statusCode);
    }

    public function getStatusCode(): int
    {
        return $this->statusCode;
    }
}

