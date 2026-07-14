<?php

declare(strict_types=1);

namespace App\Actions\Tournament;

use App\DTOs\CreateStageDTO;
use App\Models\Stage;
use App\Models\Tournament;
use App\Repositories\Contracts\StageRepositoryInterface;

class CreateStageAction
{
    public function __construct(
        private readonly StageRepositoryInterface $repository,
    ) {}

    public function handle(CreateStageDTO $dto, Tournament $tournament): Stage
    {
        return $this->repository->create($dto);
    }
}
