<?php

declare(strict_types=1);

namespace App\Services;

use App\DTOs\CreatePointSystemDTO;
use App\Models\PointSystem;
use App\Repositories\Contracts\PointSystemRepositoryInterface;

class PointSystemService
{
    public function __construct(
        private readonly PointSystemRepositoryInterface $repository,
    ) {}

    public function create(CreatePointSystemDTO $dto): PointSystem
    {
        return $this->repository->create($dto);
    }

    public function update(PointSystem $pointSystem, array $data): PointSystem
    {
        return $this->repository->update($pointSystem, $data);
    }

    public function delete(PointSystem $pointSystem): void
    {
        $this->repository->delete($pointSystem);
    }
}
