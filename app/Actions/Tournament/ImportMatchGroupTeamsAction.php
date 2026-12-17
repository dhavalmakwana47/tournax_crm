<?php

declare(strict_types=1);

namespace App\Actions\Tournament;

use App\Exceptions\MatchException;
use App\Repositories\Contracts\MatchRepositoryInterface;
use Illuminate\Support\Facades\DB;

class ImportMatchGroupTeamsAction
{
    public function __construct(
        private readonly MatchRepositoryInterface $matchRepository,
    ) {}

    /**
     * Import unassigned teams from the match's linked lobby groups with sequential slots.
     *
     * @return array{imported: int, tournament_id: int}
     */
    public function handle(int $matchId, bool $shuffle = false): array
    {
        $match = $this->matchRepository->findById($matchId);
        $match->loadMissing('group.round.stage', 'groups.teams', 'teams');

        $group = $match->group;
        if ($group === null) {
            throw new MatchException('Tournament match is missing its lobby group.', 400);
        }

        $tournamentId = (int) $group->round->stage->tournament_id;

        $linkedGroups = $match->groups;
        if ($linkedGroups->isEmpty()) {
            $match->syncLinkedGroups([(int) $group->id], (int) $group->id);
            $match->load('groups.teams');
            $linkedGroups = $match->groups;
        }

        $poolTeams = collect();
        $seen = [];
        foreach ($linkedGroups->sortBy('display_order') as $linkedGroup) {
            $teams = $linkedGroup->teams
                ->sortBy(fn ($t) => $t->pivot?->seed ?? PHP_INT_MAX)
                ->values();
            foreach ($teams as $team) {
                $teamId = (int) $team->id;
                if (isset($seen[$teamId])) {
                    continue;
                }
                $seen[$teamId] = true;
                $poolTeams->push($team);
            }
        }

        if ($poolTeams->isEmpty()) {
            throw new MatchException('No squads are assigned to this match\'s lobby groups yet. Seed teams first.', 400);
        }

        $existingTeamIds = $match->teams->pluck('id')->all();
        $missingTeams = $poolTeams->reject(fn ($t) => in_array($t->id, $existingTeamIds, true))->values();

        if ($missingTeams->isEmpty()) {
            return ['imported' => 0, 'tournament_id' => $tournamentId];
        }

        if ($shuffle) {
            $missingTeams = $missingTeams->shuffle()->values();
        }

        $usedSlots = $match->teams
            ->pluck('pivot.slot')
            ->filter(fn ($s) => $s !== null)
            ->map(fn ($s) => (int) $s)
            ->all();

        $nextSlot = 1;
        $imported = 0;

        DB::transaction(function () use ($match, $missingTeams, &$usedSlots, &$nextSlot, &$imported): void {
            foreach ($missingTeams as $team) {
                while (in_array($nextSlot, $usedSlots, true)) {
                    $nextSlot++;
                }

                $this->matchRepository->addTeam($match, (int) $team->id, $nextSlot, null);
                $usedSlots[] = $nextSlot;
                $nextSlot++;
                $imported++;
            }
        });

        return ['imported' => $imported, 'tournament_id' => $tournamentId];
    }
}
