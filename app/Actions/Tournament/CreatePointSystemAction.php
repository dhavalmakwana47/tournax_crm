<?php

declare(strict_types=1);

namespace App\Actions\Tournament;

use App\DTOs\CreatePointSystemDTO;
use App\Models\PointSystem;
use App\Repositories\Contracts\PointSystemRepositoryInterface;

class CreatePointSystemAction
{
    public function __construct(
        private readonly PointSystemRepositoryInterface $repository,
    ) {}

    public function handle(CreatePointSystemDTO $dto): PointSystem
    {
        return $this->repository->create($dto);
    }
}
