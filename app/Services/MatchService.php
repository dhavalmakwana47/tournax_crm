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
        if ($match->isScrimMatch()) {
            $this->assertScrimTeamEligible($match, $teamId);
        } else {
            $match->loadMissing('group.round.stage');
            $group = $match->group;
            if ($group === null) {
                throw new MatchException('Tournament match is missing its group.', 400);
            }

            $tournamentId = (int) $group->round->stage->tournament_id;

            if (! $this->teamRepository->isRegistered($teamId, $tournamentId)) {
                throw new MatchException('This team is not registered in the tournament.', 400);
            }

            $match->loadMissing('groups');
            $linkedGroupIds = $match->groups->pluck('id')->map(static fn ($id): int => (int) $id)->all();
            if ($linkedGroupIds === []) {
                $linkedGroupIds = [(int) $group->id];
            }

            $isAssignedToLinkedGroup = \App\Models\Group::query()
                ->whereIn('id', $linkedGroupIds)
                ->whereHas('teams', static fn ($q) => $q->where('teams.id', $teamId))
                ->exists();

            if (! $isAssignedToLinkedGroup) {
                throw new MatchException('This team is not assigned to a lobby group linked to this match.', 400);
            }
        }

        if ($match->teams()->where('team_id', $teamId)->exists()) {
            throw new MatchException('This team is already assigned to this match.', 400);
        }

        if ($slot !== null && $match->teams()->wherePivot('slot', $slot)->exists()) {
            throw new MatchException("Slot #{$slot} is already assigned to another squad in this match.", 400);
        }

        $this->repository->addTeam($match, $teamId, $slot, $lane);
    }

    private function assertScrimTeamEligible(GameMatch $match, int $teamId): void
    {
        $match->loadMissing('scrimSession');
        $sessionId = (int) $match->scrim_session_id;
        if ($sessionId <= 0) {
            throw new MatchException('Scrim match is missing its session.', 400);
        }

        $confirmed = \App\Models\ScrimBooking::query()
            ->where('scrim_session_id', $sessionId)
            ->where('team_id', $teamId)
            ->where('status', \App\Enums\ScrimBookingStatus::Confirmed->value)
            ->exists();

        if (! $confirmed) {
            throw new MatchException('Only confirmed scrim bookings can be assigned to match slots.', 400);
        }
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
