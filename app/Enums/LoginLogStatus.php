<?php

declare(strict_types=1);

namespace App\Enums;

enum LoginLogStatus: string
{
    case Success = 'success';
    case Failed  = 'failed';
    case Blocked = 'blocked';

    public static function values(): array
    {
        return array_column(self::cases(), 'value');
    }
}
