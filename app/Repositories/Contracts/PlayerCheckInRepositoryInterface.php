<?php

declare(strict_types=1);

namespace App\Repositories\Contracts;

use App\Models\Tournament;
use App\Models\TournamentTeam;

interface PlayerCheckInRepositoryInterface
{
    public function findTournamentWithSettingsOrFail(int $tournamentId): Tournament;

    public function findEntryOrFail(int $tournamentId, int $teamId): TournamentTeam;

    public function userCanManageTeamCheckIn(int $userId, int $teamId, int $tournamentId): bool;

    public function markCheckedIn(TournamentTeam $entry): TournamentTeam;
}

