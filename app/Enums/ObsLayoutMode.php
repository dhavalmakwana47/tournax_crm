<?php

declare(strict_types=1);

namespace App\Enums;

enum ObsLayoutMode: string
{
    case Side  = 'side';
    case Table = 'table';

    /** @return list<string> */
    public static function values(): array
    {
        return array_column(self::cases(), 'value');
    }
}

