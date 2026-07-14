<?php

declare(strict_types=1);

namespace App\Repositories\Contracts;

use App\DTOs\CreateRoundDTO;
use App\Models\Round;
use Illuminate\Database\Eloquent\Collection;

interface RoundRepositoryInterface
{
    public function create(CreateRoundDTO $dto): Round;

    public function nextRoundNumber(int $stageId): int;

    /** @return \Illuminate\Database\Eloquent\Collection<int, Round> */
    public function getByStage(int $stageId): Collection;

    public function findById(int $roundId): Round;

    public function update(Round $round, array $data): Round;

    public function delete(Round $round): void;
}
