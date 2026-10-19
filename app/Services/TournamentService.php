<?php

declare(strict_types=1);

namespace App\Services;

use App\DTOs\CreateTournamentDTO;
use App\DTOs\UpdateTournamentDTO;
use App\Models\Tournament;
use App\Repositories\Contracts\TournamentRepositoryInterface;
use Illuminate\Pagination\LengthAwarePaginator;

class TournamentService
{
    public function __construct(
        private readonly TournamentRepositoryInterface $repository,
    ) {}

    public function create(CreateTournamentDTO $dto): Tournament
    {
        return $this->repository->create($dto);
    }

    public function update(Tournament $tournament, UpdateTournamentDTO $dto): Tournament
    {
        return $this->repository->update($tournament, $dto);
    }

    public function listByUser(int $userId, int $perPage = 15, ?string $status = null, array $with = []): LengthAwarePaginator
    {
        return $this->repository->paginateByUser($userId, $perPage, $status, $with);
    }

    /**
     * @param array<string>|null $statuses
     */
    public function countByUser(int $userId, ?array $statuses = null): int
    {
        return $this->repository->countByUser($userId, $statuses);
    }
}
