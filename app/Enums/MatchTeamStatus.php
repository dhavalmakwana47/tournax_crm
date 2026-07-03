<?php

declare(strict_types=1);

namespace App\Enums;

enum MatchTeamStatus: string
{
    case Confirmed = 'confirmed';
    case NoShow    = 'no_show';
    case Disqualified = 'disqualified';
}
