<?php

declare(strict_types=1);

namespace App\Repositories\Eloquent;

use App\DTOs\CreateStageDTO;
use App\Models\Stage;
use App\Repositories\Contracts\StageRepositoryInterface;
use Illuminate\Database\Eloquent\Collection;

class StageRepository implements StageRepositoryInterface
{
    public function create(CreateStageDTO $dto): Stage
    {
        return Stage::create([
            'tournament_id' => $dto->tournamentId,
            'name'          => $dto->name,
            'stage_type'    => $dto->stageType,
            'order'         => $dto->order,
            'status'        => \App\Enums\StageStatus::Pending,
        ]);
    }

    public function nextOrder(int $tournamentId): int
    {
        return Stage::where('tournament_id', $tournamentId)->max('order') + 1;
    }

    public function getByTournament(int $tournamentId): Collection
    {
        return Stage::where('tournament_id', $tournamentId)
            ->orderBy('order')
            ->get();
    }

    public function findById(int $stageId): Stage
    {
        return Stage::findOrFail($stageId);
    }

    public function update(Stage $stage, array $data): Stage
    {
        $stage->update($data);

        return $stage->fresh();
    }

    public function delete(Stage $stage): void
    {
        $stage->delete();
    }
}
