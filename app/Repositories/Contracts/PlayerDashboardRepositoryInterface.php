<?php

declare(strict_types=1);

namespace App\Repositories\Contracts;

use App\Models\GameMatch;
use Illuminate\Support\Collection;

interface PlayerDashboardRepositoryInterface
{
    public function getPlayerRosterEntries(int $userId): Collection;

    /**
     * @param  array<int, int>  $playerIds
     * @param  array<int, int>  $teamIds
     * @return array{matches_played: int, total_kills: int, total_damage: int, avg_finish: ?float}
     */
    public function getPlayerAggregateStats(array $playerIds, array $teamIds): array;

    /**
     * @param  array<int, int>  $teamIds
     */
    public function getNextActionableMatch(array $teamIds): ?GameMatch;

    /**
     * @param  array<int, int>  $teamIds
     */
    public function countActiveTournamentsForTeams(array $teamIds): int;

    /**
     * @param  array<int, int>  $teamIds
     */
    public function getJoinedTournaments(array $teamIds, int $limit = 8): Collection;

    /**
     * @param  array<int, int>  $tournamentIds
     * @param  array<int, int>  $teamIds
     */
    public function getTournamentStandingsForTeams(array $tournamentIds, array $teamIds): Collection;
}

