<?php

declare(strict_types=1);

namespace App\Actions\Tournament;

use App\DTOs\CreateRoundDTO;
use App\Models\Round;
use App\Models\Stage;
use App\Repositories\Contracts\RoundRepositoryInterface;

class CreateRoundAction
{
    public function __construct(
        private readonly RoundRepositoryInterface $repository,
    ) {}

    public function handle(CreateRoundDTO $dto, Stage $stage): Round
    {
        return $this->repository->create($dto);
    }
}
