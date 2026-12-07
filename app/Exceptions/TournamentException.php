<?php

declare(strict_types=1);

namespace App\Exceptions;

use RuntimeException;

class TournamentException extends RuntimeException
{
    public static function notFound(int $id): self
    {
        return new self("Tournament #{$id} was not found.", 404);
    }

    public static function deleteFailed(string $reason): self
    {
        return new self("Failed to delete tournament: {$reason}", 500);
    }
}

