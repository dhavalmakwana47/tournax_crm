<?php

declare(strict_types=1);

namespace App\Exceptions;

use Exception;

class GameException extends Exception
{
    public static function notFound(string|int $id): self
    {
        return new self("Game [{$id}] not found.");
    }

    public static function hasActiveData(string $name): self
    {
        return new self("Cannot delete \"{$name}\" because it has linked tournaments, teams, or players.");
    }
}
