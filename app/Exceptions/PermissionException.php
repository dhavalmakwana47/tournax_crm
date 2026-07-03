<?php

declare(strict_types=1);

namespace App\Exceptions;

use Exception;

class PermissionException extends Exception
{
    public static function notFound(string|int $id): self
    {
        return new self("Permission [{$id}] not found.");
    }
}
