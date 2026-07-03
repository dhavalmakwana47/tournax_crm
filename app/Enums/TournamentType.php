<?php

declare(strict_types=1);

namespace App\Enums;

enum TournamentType: string
{
    case League      = 'league';
    case Knockout    = 'knockout';
    case Swiss       = 'swiss';
    case BattleRoyale = 'battle_royale';
}
