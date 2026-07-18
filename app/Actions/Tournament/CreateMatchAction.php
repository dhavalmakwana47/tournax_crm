<?php

declare(strict_types=1);

namespace App\Actions\Tournament;

use App\DTOs\CreateMatchDTO;
use App\Models\GameMatch;
use App\Models\Group;
use App\Repositories\Contracts\MatchRepositoryInterface;

class CreateMatchAction
{
    public function __construct(
        private readonly MatchRepositoryInterface $repository,
    ) {}

    public function handle(CreateMatchDTO $dto, Group $group): GameMatch
    {
        return $this->repository->create($dto);
    }
}
