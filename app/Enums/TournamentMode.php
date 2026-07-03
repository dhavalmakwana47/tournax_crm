<?php

declare(strict_types=1);

namespace App\Enums;

enum TournamentMode: string
{
    case Solo  = 'solo';
    case Duo   = 'duo';
    case Squad = 'squad';
}
