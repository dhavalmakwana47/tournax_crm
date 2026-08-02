<?php

declare(strict_types=1);

namespace App\Repositories\Contracts;

use App\DTOs\CreateStageDTO;
use App\Models\Stage;
use Illuminate\Pagination\LengthAwarePaginator;

interface StageRepositoryInterface
{
    public function create(CreateStageDTO $dto): Stage;

    public function nextOrder(int $tournamentId): int;

    public function getByTournament(int $tournamentId, int $perPage = 15): LengthAwarePaginator;

    public function findById(int $stageId): Stage;

    public function update(Stage $stage, array $data): Stage;

    public function delete(Stage $stage): void;
}
