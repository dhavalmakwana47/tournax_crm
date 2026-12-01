<?php

declare(strict_types=1);

namespace App\Enums;

enum ObsLeaderboardScope: string
{
    case Match      = 'match';
    case Group      = 'group';
    case Round      = 'round';
    case Stage      = 'stage';
    case Tournament = 'tournament';

    public function label(): string
    {
        return match ($this) {
            self::Match      => 'Match Live',
            self::Group      => 'Group Standings',
            self::Round      => 'Round Standings',
            self::Stage      => 'Stage Standings',
            self::Tournament => 'Tournament Standings',
        };
    }

    /** @return list<string> */
    public static function values(): array
    {
        return array_column(self::cases(), 'value');
    }
}

