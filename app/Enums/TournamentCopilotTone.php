<?php

declare(strict_types=1);

namespace App\Enums;

enum TournamentCopilotTone: string
{
    case Competitive = 'competitive';
    case Casual = 'casual';
    case Community = 'community';
    case Corporate = 'corporate';
}
