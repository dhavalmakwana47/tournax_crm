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
     * Recalculate from round level upward (after a group is deleted).
     */
    public function recalculateFromRound(int $roundId, int $stageId, int $tournamentId): void
    {
        $this->repository->recalculateRound($roundId);
        $this->repository->recalculateStage($stageId);
        $this->repository->recalculateTournament($tournamentId);
    }

    /**
     * Recalculate from stage level upward (after a round is deleted).
     */
    public function recalculateFromStage(int $stageId, int $tournamentId): void
    {
        $this->repository->recalculateStage($stageId);
        $this->repository->recalculateTournament($tournamentId);
    }

    /**
     * Recalculate only the tournament leaderboard (after a stage is deleted).
     */
    public function recalculateTournament(int $tournamentId): void
    {
        $this->repository->recalculateTournament($tournamentId);
    }

    /**
     * Recalculate all scopes affected by a team deletion.
     *
     * @param array<array{group_id:int,round_id:int,stage_id:int,tournament_id:int}> $scopes
     */
    public function recalculateScopes(array $scopes): void
    {
        $groupIds      = array_unique(array_column($scopes, 'group_id'));
        $roundIds      = array_unique(array_column($scopes, 'round_id'));
        $stageIds      = array_unique(array_column($scopes, 'stage_id'));
        $tournamentIds = array_unique(array_column($scopes, 'tournament_id'));

        foreach ($groupIds as $id) {
            $this->repository->recalculateGroup($id);
        }
        foreach ($roundIds as $id) {
            $this->repository->recalculateRound($id);
        }
        foreach ($stageIds as $id) {
            $this->repository->recalculateStage($id);
        }
        foreach ($tournamentIds as $id) {
            $this->repository->recalculateTournament($id);
        }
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
