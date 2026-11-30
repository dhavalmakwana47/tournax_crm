<?php

declare(strict_types=1);

namespace App\Actions\Tournament;

use App\Http\Resources\Tournament\LeaderboardResource;
use App\Models\Tournament;
use App\Repositories\Contracts\LeaderboardRepositoryInterface;

class GetTournamentLeaderboardsAction
{
    public function __construct(
        private readonly LeaderboardRepositoryInterface $repository,
    ) {}

    /**
     * Build leaderboard standings across all 5 scopes for the tournament workspace.
     *
     * @return array<string, mixed>
     */
    public function handle(Tournament $tournament): array
    {
        $stageIds = [];
        $roundIds = [];
        $groupIds = [];
        $matchesById = [];

        foreach ($tournament->stages as $stage) {
            $stageIds[] = (int) $stage->id;

            foreach ($stage->rounds as $round) {
                $roundIds[] = (int) $round->id;

                foreach ($round->groups as $group) {
                    $groupIds[] = (int) $group->id;

                    foreach ($group->matches as $match) {
                        $sortedResults = $match->results->sortBy('rank')->values();
                        $matchesById[(string) $match->id] = LeaderboardResource::collection($sortedResults)->resolve();
                    }
                }
            }
        }

        $tournamentRows = $this->repository->getTournamentStandings((int) $tournament->id);
        $stageGroups = $this->repository->getStageStandingsByIds($stageIds)->groupBy('stage_id');
        $roundGroups = $this->repository->getRoundStandingsByIds($roundIds)->groupBy('round_id');
        $groupGroups = $this->repository->getGroupStandingsByIds($groupIds)->groupBy('group_id');

        $stages = [];
        foreach ($stageIds as $id) {
            $stages[(string) $id] = LeaderboardResource::collection($stageGroups->get($id, collect()))->resolve();
        }

        $rounds = [];
        foreach ($roundIds as $id) {
            $rounds[(string) $id] = LeaderboardResource::collection($roundGroups->get($id, collect()))->resolve();
        }

        $groups = [];
        foreach ($groupIds as $id) {
            $groups[(string) $id] = LeaderboardResource::collection($groupGroups->get($id, collect()))->resolve();
        }

        return [
            'tournament' => LeaderboardResource::collection($tournamentRows)->resolve(),
            'stages'     => $stages,
            'rounds'     => $rounds,
            'groups'     => $groups,
            'matches'    => $matchesById,
        ];
    }
}

