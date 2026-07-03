<?php

declare(strict_types=1);

namespace App\Enums;

enum RoleEnum: string
{
    case SuperAdmin = 'Super Admin';
    case Admin      = 'Admin';
    case Organizer  = 'Organizer';
    case Player     = 'Player';

    /** Roles that cannot be deleted */
    public static function protected(): array
    {
        return [self::SuperAdmin->value];
    }

    public static function values(): array
    {
        return array_column(self::cases(), 'value');
    }
}
