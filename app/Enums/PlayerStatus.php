<?php

declare(strict_types=1);

namespace App\Enums;

enum PlayerStatus: string
{
    case Active    = 'active';
    case Inactive  = 'inactive';
    case Substitute = 'substitute';
    case Banned    = 'banned';
}
