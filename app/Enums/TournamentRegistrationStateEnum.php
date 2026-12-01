<?php

declare(strict_types=1);

namespace App\Enums;

enum TournamentRegistrationStateEnum: string
{
    case Open             = 'open';
    case NotConfigured    = 'not_configured';
    case Deactivated      = 'deactivated';
    case Upcoming         = 'upcoming';
    case Expired          = 'expired';
    case Full             = 'full';
    case TournamentClosed = 'tournament_closed';

    public function isOpen(): bool
    {
        return $this === self::Open;
    }

    public function publicLabel(): string
    {
        return match ($this) {
            self::Open             => 'Registration Open',
            self::Upcoming         => 'Opens Soon',
            self::Full             => 'Slots Full',
            self::NotConfigured,
            self::Deactivated,
            self::Expired,
            self::TournamentClosed => 'Registration Closed',
        };
    }

    public function organizerLabel(): string
    {
        return match ($this) {
            self::Open             => 'Open & Accepting Requests',
            self::NotConfigured    => 'Closed (Window Not Configured)',
            self::Deactivated      => 'Closed (Toggle Inactive)',
            self::Upcoming         => 'Scheduled (Not Started Yet)',
            self::Expired          => 'Closed (Window Ended)',
            self::Full             => 'Closed (Max Teams Reached)',
            self::TournamentClosed => 'Closed (Publish Tournament First)',
        };
    }
}

