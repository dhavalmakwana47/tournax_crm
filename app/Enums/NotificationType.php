<?php

declare(strict_types=1);

namespace App\Enums;

enum NotificationType: string
{
    case MatchScheduled  = 'match_scheduled';
    case ResultUploaded  = 'result_uploaded';
    case TeamApproved    = 'team_approved';
    case TeamRejected    = 'team_rejected';
    case StageAdvanced   = 'stage_advanced';
    case TournamentUpdate = 'tournament_update';
}
