<?php

declare(strict_types=1);

namespace App\Services;

use App\Repositories\Contracts\LeaderboardRepositoryInterface;
use Illuminate\Database\Eloquent\Collection;

class LeaderboardService
{
    public function __construct(
        private readonly LeaderboardRepositoryInterface $repository,
    ) {}

    /**
     * Recalculate standings across all parent scopes for a match.
     */
    public function recalculate(int $groupId, int $roundId, int $stageId, int $tournamentId): void
    {
        $this->repository->recalculateGroup($groupId);
        $this->repository->recalculateRound($roundId);
        $this->repository->recalculateStage($stageId);
        $this->repository->recalculateTournament($tournamentId);
    }

    /**
     * Get group standings.
     */
    public function getGroupStandings(int $groupId): Collection
    {
        return $this->repository->getGroupStandings($groupId);
    }

    /**
     * Get round standings.
     */
    public function getRoundStandings(int $roundId): Collection
    {
        return $this->repository->getRoundStandings($roundId);
    }

    /**
     * Get stage standings.
     */
    public function getStageStandings(int $stageId): Collection
    {
        return $this->repository->getStageStandings($stageId);
    }

    /**
     * Get tournament standings.
     */
    public function getTournamentStandings(int $tournamentId): Collection
    {
        return $this->repository->getTournamentStandings($tournamentId);
    }

    /**
     * Get match standings.
     */
    public function getMatchStandings(int $matchId): Collection
    {
        return $this->repository->getMatchStandings($matchId);
    }
}
