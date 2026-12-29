<?php

declare(strict_types=1);

namespace App\Exceptions;

use RuntimeException;

class AppErrorLogNotFoundException extends RuntimeException
{
    public static function withId(int $id): self
    {
        return new self("App error log #{$id} was not found.", 404);
    }
}

