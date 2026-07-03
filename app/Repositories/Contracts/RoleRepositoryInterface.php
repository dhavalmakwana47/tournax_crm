<?php

declare(strict_types=1);

namespace App\Repositories\Contracts;

use App\DTOs\RoleDTO;
use Illuminate\Database\Eloquent\Collection;
use Spatie\Permission\Models\Role;

interface RoleRepositoryInterface
{
    public function all(): Collection;

    public function findById(int $id): Role;

    public function findByName(string $name): Role;

    public function create(RoleDTO $dto): Role;

    public function update(Role $role, RoleDTO $dto): Role;

    public function delete(Role $role): void;

    public function syncPermissions(Role $role, array $permissions): Role;

    public function givePermissions(Role $role, array $permissions): Role;

    public function revokePermissions(Role $role, array $permissions): Role;
}
