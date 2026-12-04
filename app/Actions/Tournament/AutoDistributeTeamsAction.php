<?php

declare(strict_types=1);

namespace App\Actions\Tournament;

use App\DTOs\AutoDistributeTeamsDTO;
use App\Exceptions\GroupException;
use App\Repositories\Contracts\GroupRepositoryInterface;
use App\Repositories\Contracts\RoundRepositoryInterface;
use App\Repositories\Contracts\TeamRepositoryInterface;
use App\Services\PlanQuotaService;
use Illuminate\Support\Facades\DB;

class AutoDistributeTeamsAction
{
    public function __construct(
        private readonly RoundRepositoryInterface $roundRepository,
        private readonly GroupRepositoryInterface $groupRepository,
        private readonly TeamRepositoryInterface $teamRepository,
        private readonly ?PlanQuotaService $planQuotaService = null,
    ) {}

    /**
     * @return array{assigned: int, tournament_id: int, round_name: string}
     */
    public function handle(AutoDistributeTeamsDTO $dto): array
    {
        $round = $this->roundRepository->findById($dto->roundId);
        $round->loadMissing('stage.tournament', 'groups.teams');

        $this->planQuotaService?->assertFeatureEnabled(
            (int) $round->stage->tournament->created_by,
            'allow_bulk_seeding',
            'Auto-distributing squads',
        );

        if ($round->groups->isEmpty()) {
            throw new GroupException('Create lobby groups for this round before distributing squads.', 400);
        }

        $tournamentId = (int) $round->stage->tournament_id;
        $groups = $round->groups->sortBy('display_order')->values();

        $alreadyAssignedIds = $groups
            ->flatMap(fn ($group) => $group->teams->pluck('id'))
            ->unique()
            ->all();

        $unassignedTeams = $this->teamRepository
            ->getByTournament($tournamentId)
            ->reject(fn ($team) => in_array($team->id, $alreadyAssignedIds, true))
            ->values();

        if ($unassignedTeams->isEmpty()) {
            return [
                'assigned'      => 0,
                'tournament_id' => $tournamentId,
                'round_name'    => $round->name,
            ];
        }

        if ($dto->shuffle) {
            $unassignedTeams = $unassignedTeams->shuffle()->values();
        }

        $groupCounts = [];
        foreach ($groups as $group) {
            $groupCounts[$group->id] = $group->teams->count();
        }

        $assigned = 0;

        DB::transaction(function () use ($unassignedTeams, $groups, &$groupCounts, &$assigned): void {
            foreach ($unassignedTeams as $team) {
                $targetGroup = $groups->sortBy(fn ($g) => $groupCounts[$g->id])->first();
                $seed = $groupCounts[$targetGroup->id] + 1;

                $this->groupRepository->addTeam($targetGroup, (int) $team->id, $seed);
                $groupCounts[$targetGroup->id] = $seed;
                $assigned++;
            }
        });

        return [
            'assigned'      => $assigned,
            'tournament_id' => $tournamentId,
            'round_name'    => $round->name,
        ];
    }
}

