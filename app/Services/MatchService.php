<?php

declare(strict_types=1);

namespace App\Services;

use App\Exceptions\MatchException;
use App\Models\GameMatch;
use App\Repositories\Contracts\MatchRepositoryInterface;
use App\Repositories\Contracts\TeamRepositoryInterface;

class MatchService
{
    public function __construct(
        private readonly MatchRepositoryInterface $repository,
        private readonly TeamRepositoryInterface $teamRepository,
    ) {}

    /**
     * Add a team to a match.
     */
    public function addTeam(GameMatch $match, int $teamId, ?int $slot, ?string $lane): void
    {
        $match->loadMissing('group.round.stage');
        $group        = $match->group;
        $tournamentId = (int) $group->round->stage->tournament_id;

        // 1. Verify the team is registered in the tournament
        if (! $this->teamRepository->isRegistered($teamId, $tournamentId)) {
            throw new MatchException('This team is not registered in the tournament.', 400);
        }

        // 2. Verify the team is assigned to the parent group
        $isAssignedToGroup = $group->teams()->where('team_id', $teamId)->exists();
        if (! $isAssignedToGroup) {
            throw new MatchException('This team is not assigned to the parent group of this match.', 400);
        }

        // 3. Verify if the team is already in this match
        if ($match->teams()->where('team_id', $teamId)->exists()) {
            throw new MatchException('This team is already assigned to this match.', 400);
        }

        // 4. Prevent assigning two teams to the same slot number in this match
        if ($slot !== null && $match->teams()->wherePivot('slot', $slot)->exists()) {
            throw new MatchException("Slot #{$slot} is already assigned to another squad in this match.", 400);
        }

        $this->repository->addTeam($match, $teamId, $slot, $lane);
    }

    /**
     * Remove a team from a match.
     */
    public function removeTeam(GameMatch $match, int $teamId): void
    {
        if (! $match->teams()->where('team_id', $teamId)->exists()) {
            throw new MatchException('This team is not assigned to this match.', 400);
        }

        if ($this->repository->hasTeamResults((int) $match->id, $teamId)) {
            throw new MatchException('Cannot remove a team that already has recorded results in this match. Reset match results first.', 400);
        }

        $this->repository->removeTeam($match, $teamId);
    }

    /**
     * Bulk update/swap team slots, lanes, and statuses in a match.
     */
    public function updateSlots(GameMatch $match, array $slots): void
    {
        \Illuminate\Support\Facades\DB::transaction(function () use ($match, $slots): void {
            foreach ($slots as $item) {
                $teamId = (int) $item['team_id'];
                $slot   = isset($item['slot']) ? (int) $item['slot'] : null;

                if ($match->teams()->where('team_id', $teamId)->exists()) {
                    $payload = ['slot' => $slot];

                    if (array_key_exists('lane', $item)) {
                        $payload['lane'] = $item['lane'] !== '' ? $item['lane'] : null;
                    }

                    if (! empty($item['status'])) {
                        $payload['status'] = (string) $item['status'];
                    }

                    $match->teams()->updateExistingPivot($teamId, $payload);
                }
            }
        });
    }
}
