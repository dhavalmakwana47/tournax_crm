<?php

declare(strict_types=1);

namespace App\Repositories\Eloquent;

use App\DTOs\CreateStageDTO;
use App\Enums\StageStatus;
use App\Models\Stage;
use App\Repositories\Contracts\StageRepositoryInterface;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\DB;

class StageRepository implements StageRepositoryInterface
{
    public function create(CreateStageDTO $dto): Stage
    {
        return Stage::create([
            'tournament_id' => $dto->tournamentId,
            'name'          => $dto->name,
            'stage_type'    => $dto->stageType,
            'order'         => $dto->order,
            'status'        => $dto->status,
        ]);
    }

    public function nextOrder(int $tournamentId): int
    {
        return Stage::where('tournament_id', $tournamentId)->max('order') + 1;
    }

    public function getByTournament(int $tournamentId, int $perPage = 15): LengthAwarePaginator
    {
        return Stage::where('tournament_id', $tournamentId)
            ->withCount('rounds')
            ->addSelect([
                'matches_count' => DB::table('matches')
                    ->selectRaw('COUNT(*)')
                    ->join('groups', 'groups.id', '=', 'matches.group_id')
                    ->join('rounds', 'rounds.id', '=', 'groups.round_id')
                    ->whereColumn('rounds.stage_id', 'stages.id'),
                'teams_count' => DB::table('group_team')
                    ->selectRaw('COUNT(*)')
                    ->join('groups', 'groups.id', '=', 'group_team.group_id')
                    ->join('rounds', 'rounds.id', '=', 'groups.round_id')
                    ->whereColumn('rounds.stage_id', 'stages.id'),
            ])
            ->orderBy('order')
            ->paginate($perPage);
    }

    public function findById(int $stageId): Stage
    {
        return Stage::findOrFail($stageId);
    }

    public function update(Stage $stage, array $data): Stage
    {
        return DB::transaction(function () use ($stage, $data): Stage {
            $stage->update($data);

            if (TournamentHierarchyCompletion::matchesStatus($data['status'] ?? null, StageStatus::Completed)) {
                app(TournamentHierarchyCompletion::class)->completeStageChildren((int) $stage->id);
            }

            return $stage->fresh();
        });
    }

    public function delete(Stage $stage): void
    {
        $stage->delete();
    }
}
