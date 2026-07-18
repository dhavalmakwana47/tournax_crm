<?php

declare(strict_types=1);

namespace App\Services;

use App\Exceptions\GroupException;
use App\Models\Group;
use App\Models\TournamentTeam;
use App\Repositories\Contracts\GroupRepositoryInterface;

class GroupService
{
    public function __construct(
        private readonly GroupRepositoryInterface $repository,
    ) {}

    /**
     * Assign a team to a group.
     */
    public function addTeam(Group $group, int $teamId, ?int $seed): void
    {
        // Get tournament ID from group structure
        $group->loadMissing('round.stage');
        $tournamentId = $group->round->stage->tournament_id;

        // Verify the team belongs to the tournament
        $isRegistered = TournamentTeam::where('tournament_id', $tournamentId)
            ->where('team_id', $teamId)
            ->exists();

        if (! $isRegistered) {
            throw new GroupException('This team is not registered in the tournament.', 400);
        }

        // Verify if the team is already in this group
        if ($group->teams()->where('team_id', $teamId)->exists()) {
            throw new GroupException('This team is already assigned to this group.', 400);
        }

        $this->repository->addTeam($group, $teamId, $seed);
    }

    /**
     * Remove a team from a group.
     */
    public function removeTeam(Group $group, int $teamId): void
    {
        if (! $group->teams()->where('team_id', $teamId)->exists()) {
            throw new GroupException('This team is not assigned to this group.', 400);
        }

        $this->repository->removeTeam($group, $teamId);
    }
}
