<?php

declare(strict_types=1);

namespace App\Repositories\Contracts;

use App\DTOs\CreateRoundDTO;
use App\Models\Round;
use Illuminate\Pagination\LengthAwarePaginator;

interface RoundRepositoryInterface
{
    public function create(CreateRoundDTO $dto): Round;

    public function nextRoundNumber(int $stageId): int;

    public function getByStage(int $stageId, int $perPage = 15): LengthAwarePaginator;

    public function findById(int $roundId): Round;

    public function findWithSeedingRelations(int $roundId): Round;

    public function update(Round $round, array $data): Round;

    public function delete(Round $round): void;
}
