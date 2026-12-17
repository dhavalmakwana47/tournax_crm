<?php

declare(strict_types=1);

namespace App\Actions\Tournament;

use App\Models\GameMatch;
use App\Models\LiveMatchScore;
use App\Models\MatchResult;
use App\Models\MatchResultSubmission;
use App\Models\PlayerResult;
use App\Repositories\Contracts\MatchRepositoryInterface;
use App\Services\LeaderboardService;
use Illuminate\Support\Facades\DB;

class SyncMatchLinkedGroupsAction
{
    public function __construct(
        private readonly MatchRepositoryInterface $matchRepository,
        private readonly LeaderboardService $leaderboardService,
    ) {}

    /**
     * Persist linked lobby groups and realign match slots + team-scoped results.
     *
     * @param  list<int>  $groupIds
     * @return array{removed: int, added: int, group_ids: list<int>}
     */
    public function handle(GameMatch $match, array $groupIds): array
    {
        $match->loadMissing(['group.round.stage', 'groups', 'teams']);

        return DB::transaction(function () use ($match, $groupIds): array {
            $previousGroupIds = $match->groups
                ->pluck('id')
                ->map(static fn ($id): int => (int) $id)
                ->all();

            if ($previousGroupIds === [] && $match->group_id !== null) {
                $previousGroupIds = [(int) $match->group_id];
            }

            $match->syncLinkedGroups($groupIds, $match->group_id !== null ? (int) $match->group_id : null);
            $match->load(['groups.teams', 'teams']);

            $linkedGroups = $match->groups;
            if ($linkedGroups->isEmpty() && $match->group !== null) {
                $linkedGroups = collect([$match->group->loadMissing('teams')]);
            }

            $eligibleTeams = [];
            foreach ($linkedGroups->sortBy('display_order') as $group) {
                foreach ($group->teams->sortBy(fn ($t) => $t->pivot?->seed ?? PHP_INT_MAX) as $team) {
                    $eligibleTeams[(int) $team->id] = $team;
                }
            }
            $eligibleTeamIds = array_map('intval', array_keys($eligibleTeams));

            $slottedTeamIds = $match->teams
                ->pluck('id')
                ->map(static fn ($id): int => (int) $id)
                ->all();

            $toRemove = array_values(array_diff($slottedTeamIds, $eligibleTeamIds));
            $toAdd = array_values(array_diff($eligibleTeamIds, $slottedTeamIds));

            $removed = 0;
            foreach ($toRemove as $teamId) {
                $this->purgeTeamFromMatch($match, $teamId);
                $removed++;
            }

            if ($toRemove !== []) {
                $match->unsetRelation('teams');
                $match->load('teams');
            }

            $usedSlots = $match->teams
                ->pluck('pivot.slot')
                ->filter(fn ($s) => $s !== null)
                ->map(fn ($s) => (int) $s)
                ->all();

            $nextSlot = 1;
            $added = 0;
            foreach ($toAdd as $teamId) {
                while (in_array($nextSlot, $usedSlots, true)) {
                    $nextSlot++;
                }

                $this->matchRepository->addTeam($match, $teamId, $nextSlot, null);
                $usedSlots[] = $nextSlot;
                $nextSlot++;
                $added++;
            }

            $linkedGroupIds = $linkedGroups
                ->pluck('id')
                ->map(static fn ($id): int => (int) $id)
                ->all();

            $this->recalculateStandings($match, array_merge($previousGroupIds, $linkedGroupIds));

            return [
                'removed' => $removed,
                'added' => $added,
                'group_ids' => array_values($linkedGroupIds),
            ];
        });
    }

    private function purgeTeamFromMatch(GameMatch $match, int $teamId): void
    {
        $matchId = (int) $match->id;

        MatchResult::query()
            ->where('match_id', $matchId)
            ->where('team_id', $teamId)
            ->delete();

        PlayerResult::query()
            ->where('match_id', $matchId)
            ->where('team_id', $teamId)
            ->delete();

        LiveMatchScore::query()
            ->where('match_id', $matchId)
            ->where('team_id', $teamId)
            ->delete();

        MatchResultSubmission::query()
            ->where('match_id', $matchId)
            ->where('team_id', $teamId)
            ->delete();

        $this->matchRepository->removeTeam($match, $teamId);
    }

    /**
     * @param  list<int>  $groupIds
     */
    private function recalculateStandings(GameMatch $match, array $groupIds): void
    {
        if (! $match->isTournamentMatch() || $match->group === null) {
            return;
        }

        $match->loadMissing('group.round.stage');
        $roundId = (int) $match->group->round_id;
        $stageId = (int) $match->group->round->stage_id;
        $tournamentId = (int) $match->group->round->stage->tournament_id;

        $uniqueGroupIds = array_values(array_unique(array_filter(
            array_map('intval', $groupIds),
            static fn (int $id): bool => $id > 0,
        )));

        if ($uniqueGroupIds === [] && $match->group_id !== null) {
            $uniqueGroupIds = [(int) $match->group_id];
        }

        $scopes = array_map(
            static fn (int $groupId): array => [
                'group_id' => $groupId,
                'round_id' => $roundId,
                'stage_id' => $stageId,
                'tournament_id' => $tournamentId,
            ],
            $uniqueGroupIds,
        );

        if ($scopes !== []) {
            $this->leaderboardService->recalculateScopes($scopes);
        }
    }
}
