<?php

declare(strict_types=1);

namespace App\Actions\Tournament;

use App\Http\Resources\Tournament\PlayerLeaderboardResource;
use App\Models\Tournament;
use App\Repositories\Contracts\PlayerLeaderboardRepositoryInterface;
use Illuminate\Support\Collection;

class GetTournamentPlayerLeaderboardsAction
{
    public function __construct(
        private readonly PlayerLeaderboardRepositoryInterface $repository,
    ) {}

    /**
     * Build MVP / player leaderboard standings across all 5 tournament scopes.
     *
     * @return array<string, mixed>
     */
    public function handle(Tournament $tournament): array
    {
        $stageIds = [];
        $roundIds = [];
        $groupIds = [];
        $matchIds = [];

        foreach ($tournament->stages as $stage) {
            $stageIds[] = (int) $stage->id;
            foreach ($stage->rounds as $round) {
                $roundIds[] = (int) $round->id;
                foreach ($round->groups as $group) {
                    $groupIds[] = (int) $group->id;
                    foreach ($group->matches as $match) {
                        $matchIds[] = (int) $match->id;
                    }
                }
            }
        }

        $tournamentRows = $this->repository->getTournamentStandings((int) $tournament->id);
        $stageGroups    = $this->repository->getStageStandingsByIds($stageIds)->groupBy('scope_id');
        $roundGroups    = $this->repository->getRoundStandingsByIds($roundIds)->groupBy('scope_id');
        $groupGroups    = $this->repository->getGroupStandingsByIds($groupIds)->groupBy('scope_id');
        $matchGroups    = $this->repository->getMatchStandingsByIds($matchIds)->groupBy('scope_id');

        return [
            'tournament' => PlayerLeaderboardResource::collection($tournamentRows)->resolve(),
            'stages'     => $this->mapScopes($stageIds, $stageGroups),
            'rounds'     => $this->mapScopes($roundIds, $roundGroups),
            'groups'     => $this->mapScopes($groupIds, $groupGroups),
            'matches'    => $this->mapScopes($matchIds, $matchGroups),
        ];
    }

    /**
     * @param list<int> $ids
     * @param Collection<int|string, Collection<int, object>> $grouped
     * @return array<string, list<array<string, mixed>>>
     */
    private function mapScopes(array $ids, Collection $grouped): array
    {
        $out = [];
        foreach ($ids as $id) {
            $out[(string) $id] = PlayerLeaderboardResource::collection($grouped->get($id, collect()))->resolve();
        }

        return $out;
    }
}

