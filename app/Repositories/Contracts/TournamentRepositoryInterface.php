<?php

declare(strict_types=1);

namespace App\Repositories\Contracts;

use App\DTOs\CreateTournamentDTO;
use App\Models\Tournament;
use Illuminate\Pagination\LengthAwarePaginator;

interface TournamentRepositoryInterface
{
    public function create(CreateTournamentDTO $dto): Tournament;

    public function paginateByUser(int $userId, int $perPage): LengthAwarePaginator;
}
