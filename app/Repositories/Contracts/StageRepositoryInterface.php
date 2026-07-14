<?php

declare(strict_types=1);

namespace App\Repositories\Contracts;

use App\DTOs\CreateStageDTO;
use App\Models\Stage;

interface StageRepositoryInterface
{
    public function create(CreateStageDTO $dto): Stage;

    public function nextOrder(int $tournamentId): int;

    /** @return \Illuminate\Database\Eloquent\Collection<int, Stage> */
    public function getByTournament(int $tournamentId): \Illuminate\Database\Eloquent\Collection;

    public function findById(int $stageId): Stage;

    public function update(Stage $stage, array $data): Stage;

    public function delete(Stage $stage): void;
}
