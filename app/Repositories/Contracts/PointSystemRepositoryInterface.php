<?php

declare(strict_types=1);

namespace App\Repositories\Contracts;

use App\DTOs\CreatePointSystemDTO;
use App\Models\PointSystem;
use Illuminate\Database\Eloquent\Collection;

interface PointSystemRepositoryInterface
{
    public function create(CreatePointSystemDTO $dto): PointSystem;

    public function getByGroupOrDefaults(?int $groupId): Collection;

    public function getGlobalDefaults(): Collection;

    public function findByGroup(int $groupId): ?PointSystem;

    public function findById(int $pointSystemId): PointSystem;

    public function update(PointSystem $pointSystem, array $data): PointSystem;

    public function delete(PointSystem $pointSystem): void;
}
