<?php

declare(strict_types=1);

namespace App\Enums;

enum LeaderboardType: string
{
    case Points  = 'points';
    case Kills   = 'kills';
    case Wins    = 'wins';
    case Combined = 'combined';
}
