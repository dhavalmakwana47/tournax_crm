<?php

declare(strict_types=1);

namespace App\Exceptions;

use Exception;

class RoleException extends Exception
{
    public static function protected(string $role): self
    {
        return new self("Role [{$role}] is protected and cannot be deleted.");
    }

    public static function notFound(string|int $id): self
    {
        return new self("Role [{$id}] not found.");
    }
}
