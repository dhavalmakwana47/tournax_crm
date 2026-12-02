<?php

declare(strict_types=1);

namespace App\Enums;

enum NotificationType: string
{
    case MatchScheduled   = 'match_scheduled';
    case RoomPublished    = 'room_published';
    case ResultUploaded   = 'result_uploaded';
    case TeamApproved     = 'team_approved';
    case TeamRejected     = 'team_rejected';
    case StageAdvanced    = 'stage_advanced';
    case TournamentUpdate = 'tournament_update';

    public function label(): string
    {
        return match ($this) {
            self::MatchScheduled   => 'Match Scheduled',
            self::RoomPublished    => 'Room Unlocked',
            self::ResultUploaded   => 'Results Posted',
            self::TeamApproved     => 'Entry Approved',
            self::TeamRejected     => 'Entry Declined',
            self::StageAdvanced    => 'Stage Advanced',
            self::TournamentUpdate => 'Tournament Update',
        };
    }

    public function icon(): string
    {
        return match ($this) {
            self::MatchScheduled   => 'bi-calendar2-event',
            self::RoomPublished    => 'bi-key-fill',
            self::ResultUploaded   => 'bi-trophy-fill',
            self::TeamApproved     => 'bi-check-circle-fill',
            self::TeamRejected     => 'bi-x-circle-fill',
            self::StageAdvanced    => 'bi-graph-up-arrow',
            self::TournamentUpdate => 'bi-megaphone-fill',
        };
    }
}
