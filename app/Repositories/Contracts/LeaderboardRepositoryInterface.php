<?php

declare(strict_types=1);

namespace App\Repositories\Contracts;

use Illuminate\Database\Eloquent\Collection;

interface LeaderboardRepositoryInterface
{
    public function recalculateGroup(int $groupId): void;

    public function recalculateRound(int $roundId): void;

    public function recalculateStage(int $stageId): void;

    public function recalculateTournament(int $tournamentId): void;

    public function getGroupStandings(int $groupId): Collection;

    public function getRoundStandings(int $roundId): Collection;

    public function getStageStandings(int $stageId): Collection;

    public function getTournamentStandings(int $tournamentId): Collection;

    public function getMatchStandings(int $matchId): Collection;
}
