<?php

declare(strict_types=1);

namespace App\Enums;

enum PollScope: string
{
    case Tournament = 'tournament';
    case Stage = 'stage';
    case Round = 'round';
    case Match = 'match';
    case ScrimSession = 'scrim_session';

    public function label(): string
    {
        return match ($this) {
            self::Tournament => 'Overall Tournament',
            self::Stage => 'Stage',
            self::Round => 'Round',
            self::Match => 'Match',
            self::ScrimSession => 'Scrim Slot',
        };
    }
}

