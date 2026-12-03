<?php

declare(strict_types=1);

namespace App\Services;

use App\Exceptions\GroupException;
use App\Models\Group;
use App\Repositories\Contracts\GroupRepositoryInterface;
use App\Repositories\Contracts\TeamRepositoryInterface;

class GroupService
{
    public function __construct(
        private readonly GroupRepositoryInterface $repository,
        private readonly TeamRepositoryInterface $teamRepository,
    ) {}

    /**
     * Assign a team to a group.
     */
    public function addTeam(Group $group, int $teamId, ?int $seed): void
    {
        $group->loadMissing('round.stage');
        $tournamentId = (int) $group->round->stage->tournament_id;

        if (! $this->teamRepository->isRegistered($teamId, $tournamentId)) {
            throw new GroupException('This team is not registered in the tournament.', 400);
        }

        if ($this->repository->hasTeam($group, $teamId)) {
            throw new GroupException('This team is already assigned to this group.', 400);
        }

        $this->repository->addTeam($group, $teamId, $seed);
    }

    /**
     * Remove a team from a group.
     */
    public function removeTeam(Group $group, int $teamId): void
    {
        if (! $this->repository->hasTeam($group, $teamId)) {
            throw new GroupException('This team is not assigned to this group.', 400);
        }

        if ($this->repository->hasMatchResultsForTeam((int) $group->id, $teamId)) {
            throw new GroupException('Cannot remove a team that already has recorded match results in this group. Reset match results first.', 400);
        }

        $this->repository->removeTeam($group, $teamId);
    }
}
