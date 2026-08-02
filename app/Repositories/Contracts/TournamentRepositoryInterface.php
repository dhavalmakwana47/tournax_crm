<?php

declare(strict_types=1);

namespace App\Repositories\Contracts;

use App\DTOs\CreateTournamentDTO;
use App\DTOs\UpdateTournamentDTO;
use App\Models\Tournament;
use Illuminate\Pagination\LengthAwarePaginator;

interface TournamentRepositoryInterface
{
    public function create(CreateTournamentDTO $dto): Tournament;

    public function paginateByUser(int $userId, int $perPage, ?string $status = null, array $with = []): LengthAwarePaginator;

    public function findById(int $id): Tournament;

    public function update(Tournament $tournament, UpdateTournamentDTO $dto): Tournament;
}
