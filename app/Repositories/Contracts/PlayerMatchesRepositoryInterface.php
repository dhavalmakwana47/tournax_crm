<?php

declare(strict_types=1);

namespace App\Repositories\Contracts;

use Illuminate\Support\Collection;

interface PlayerMatchesRepositoryInterface
{
    /**
     * @return array<int, int>
     */
    public function getTeamIdsForUser(int $userId): array;

    /**
     * @param  array<int, int>  $teamIds
     */
    public function getMatchesForTeams(array $teamIds, int $limit = 60): Collection;

    /**
     * @param  array<int, int>  $groupIds
     * @param  array<int, int>  $teamIds
     */
    public function getGroupStandingsForTeams(array $groupIds, array $teamIds): Collection;

    /**
     * @param  array<int, int>  $tournamentIds
     * @param  array<int, int>  $teamIds
     */
    public function getTournamentEntriesForTeams(array $tournamentIds, array $teamIds): Collection;

    public function countLiveMatchesForUser(int $userId): int;
}

