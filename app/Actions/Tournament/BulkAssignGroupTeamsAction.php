<?php

declare(strict_types=1);

namespace App\Actions\Tournament;

use App\DTOs\BulkAssignGroupTeamsDTO;
use App\Repositories\Contracts\GroupRepositoryInterface;
use App\Repositories\Contracts\TeamRepositoryInterface;
use App\Services\PlanQuotaService;
use Illuminate\Support\Facades\DB;

class BulkAssignGroupTeamsAction
{
    public function __construct(
        private readonly GroupRepositoryInterface $groupRepository,
        private readonly TeamRepositoryInterface $teamRepository,
        private readonly ?PlanQuotaService $planQuotaService = null,
    ) {}

    /**
     * @return array{assigned: int, tournament_id: int, group_name: string}
     */
    public function handle(BulkAssignGroupTeamsDTO $dto): array
    {
        $group = $this->groupRepository->findById($dto->groupId);
        $group->loadMissing('round.stage.tournament', 'teams');

        $this->planQuotaService?->assertFeatureEnabled(
            (int) $group->round->stage->tournament->created_by,
            'allow_bulk_seeding',
            'Bulk squad seeding',
        );

        $tournamentId = (int) $group->round->stage->tournament_id;
        $registeredIds = $this->teamRepository->getByTournament($tournamentId)->pluck('id')->all();
        $existingIds = $group->teams->pluck('id')->all();

        $nextSeed = (int) ($group->teams->max('pivot.seed') ?? $group->teams->count()) + 1;
        $assigned = 0;

        DB::transaction(function () use ($dto, $group, $registeredIds, $existingIds, &$nextSeed, &$assigned): void {
            foreach ($dto->teamIds as $teamId) {
                if (! in_array($teamId, $registeredIds, true) || in_array($teamId, $existingIds, true)) {
                    continue;
                }

                $this->groupRepository->addTeam($group, $teamId, $nextSeed);
                $nextSeed++;
                $assigned++;
            }
        });

        return [
            'assigned'      => $assigned,
            'tournament_id' => $tournamentId,
            'group_name'    => $group->name,
        ];
    }
}

