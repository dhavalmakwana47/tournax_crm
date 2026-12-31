<?php

declare(strict_types=1);

namespace App\Repositories\Contracts;

use Illuminate\Support\Collection;

interface PlayerLeaderboardRepositoryInterface
{
    /**
     * @return Collection<int, object>
     */
    public function getTournamentStandings(int $tournamentId): Collection;

    /**
     * @param list<int> $stageIds
     * @return Collection<int, object>
     */
    public function getStageStandingsByIds(array $stageIds): Collection;

    /**
     * @param list<int> $roundIds
     * @return Collection<int, object>
     */
    public function getRoundStandingsByIds(array $roundIds): Collection;

    /**
     * @param list<int> $groupIds
     * @return Collection<int, object>
     */
    public function getGroupStandingsByIds(array $groupIds): Collection;

    /**
     * @param list<int> $matchIds
     * @return Collection<int, object>
     */
    public function getMatchStandingsByIds(array $matchIds): Collection;
}

