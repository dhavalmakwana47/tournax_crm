<?php

declare(strict_types=1);

namespace App\Actions\Tournament;

use App\Services\TournamentService;
use Illuminate\Pagination\LengthAwarePaginator;

class ListMyTournamentsAction
{
    public function __construct(
        private readonly TournamentService $service,
    ) {}

    public function handle(int $userId, int $perPage = 15, ?string $status = null, array $with = []): LengthAwarePaginator
    {
        return $this->service->listByUser($userId, $perPage, $status, $with);
    }
}
