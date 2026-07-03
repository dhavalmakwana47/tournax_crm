<?php

declare(strict_types=1);

namespace App\Repositories\Contracts;

use App\DTOs\PermissionDTO;
use Illuminate\Database\Eloquent\Collection;
use Spatie\Permission\Models\Permission;

interface PermissionRepositoryInterface
{
    public function all(): Collection;

    public function allGrouped(): array;

    public function findById(int $id): Permission;

    public function create(PermissionDTO $dto): Permission;

    public function update(Permission $permission, PermissionDTO $dto): Permission;

    public function delete(Permission $permission): void;
}
