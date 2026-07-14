<?php

declare(strict_types=1);

namespace App\Repositories\Eloquent;

use App\DTOs\CreateRoundDTO;
use App\Models\Round;
use App\Repositories\Contracts\RoundRepositoryInterface;
use Illuminate\Database\Eloquent\Collection;

class RoundRepository implements RoundRepositoryInterface
{
    public function create(CreateRoundDTO $dto): Round
    {
        return Round::create([
            'stage_id'         => $dto->stageId,
            'name'             => $dto->name,
            'round_number'     => $dto->roundNumber,
            'number_of_groups' => $dto->numberOfGroups,
            'status'           => \App\Enums\RoundStatus::Pending,
        ]);
    }

    public function nextRoundNumber(int $stageId): int
    {
        return (int) (Round::where('stage_id', $stageId)->max('round_number') ?? 0) + 1;
    }

    public function getByStage(int $stageId): Collection
    {
        return Round::where('stage_id', $stageId)
            ->orderBy('round_number')
            ->get();
    }

    public function findById(int $roundId): Round
    {
        return Round::findOrFail($roundId);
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
