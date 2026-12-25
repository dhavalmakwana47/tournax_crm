<?php

declare(strict_types=1);

namespace App\Repositories\Eloquent;

use App\DTOs\CreateRoundDTO;
use App\Enums\RoundStatus;
use App\Models\Round;
use App\Repositories\Contracts\RoundRepositoryInterface;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\DB;

class RoundRepository implements RoundRepositoryInterface
{
    public function create(CreateRoundDTO $dto): Round
    {
        return Round::create([
            'stage_id'         => $dto->stageId,
            'name'             => $dto->name,
            'round_number'     => $dto->roundNumber,
            'number_of_groups' => $dto->numberOfGroups,
            'status'           => $dto->status,
        ]);
    }

    public function nextRoundNumber(int $stageId): int
    {
        return (int) (Round::where('stage_id', $stageId)->max('round_number') ?? 0) + 1;
    }

    public function getByStage(int $stageId, int $perPage = 15): LengthAwarePaginator
    {
        return Round::where('stage_id', $stageId)
            ->withCount('groups')
            ->orderBy('round_number')
            ->paginate($perPage);
    }

    public function findById(int $roundId): Round
    {
        return Round::findOrFail($roundId);
    }

    public function findWithSeedingRelations(int $roundId): Round
    {
        return Round::with(['stage.tournament', 'groups.teams'])->findOrFail($roundId);
    }

    public function update(Round $round, array $data): Round
    {
        return DB::transaction(function () use ($round, $data): Round {
            $round->update($data);

            if (TournamentHierarchyCompletion::matchesStatus($data['status'] ?? null, RoundStatus::Completed)) {
                app(TournamentHierarchyCompletion::class)->completeRoundChildren((int) $round->id);
            }

            return $round->fresh();
        });
    }

    public function delete(Round $round): void
    {
        $round->delete();
    }
}
