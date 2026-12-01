<?php

declare(strict_types=1);

namespace App\Enums;

enum ObsLayoutMode: string
{
    case Side     = 'side';
    case SidePro  = 'side_pro';
    case Table    = 'table';
    case TablePro = 'table_pro';

    /** @return list<string> */
    public static function values(): array
    {
        return array_column(self::cases(), 'value');
    }
}
