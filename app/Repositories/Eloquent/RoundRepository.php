<?php

declare(strict_types=1);

namespace App\Repositories\Eloquent;

use App\DTOs\CreateRoundDTO;
use App\Models\Round;
use App\Repositories\Contracts\RoundRepositoryInterface;
use Illuminate\Pagination\LengthAwarePaginator;

class RoundRepository implements RoundRepositoryInterface
{
    public function create(CreateRoundDTO $dto): Round
    {
        return Round::create([
            'stage_id'         => $dto->stageId,
            'name'             => $dto->name,
            'description'      => $dto->description,
            'round_number'     => $dto->roundNumber,
            'number_of_groups' => $dto->numberOfGroups,
            'status'           => $dto->status,
            'start_at'         => $dto->startAt,
            'end_at'           => $dto->endAt,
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
        $round->update($data);

        return $round->fresh();
    }

    public function delete(Round $round): void
    {
        $round->delete();
    }
}
