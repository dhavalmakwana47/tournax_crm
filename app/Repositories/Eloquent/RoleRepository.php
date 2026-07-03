<?php

declare(strict_types=1);

namespace App\Repositories\Eloquent;

use App\DTOs\RoleDTO;
use App\Exceptions\RoleException;
use App\Repositories\Contracts\RoleRepositoryInterface;
use Illuminate\Database\Eloquent\Collection;
use Spatie\Permission\Models\Role;

class RoleRepository implements RoleRepositoryInterface
{
    public function all(): Collection
    {
        return Role::with('permissions')->get();
    }

    public function findById(int $id): Role
    {
        return Role::with('permissions')->findOrFail($id);
    }

    public function findByName(string $name): Role
    {
        $role = Role::findByName($name);

        if (! $role) {
            throw RoleException::notFound($name);
        }

        return $role;
    }

    public function create(RoleDTO $dto): Role
    {
        return Role::create([
            'name'       => $dto->name,
            'guard_name' => $dto->guardName,
        ]);
    }

    public function update(Role $role, RoleDTO $dto): Role
    {
        $role->update([
            'name'       => $dto->name,
            'guard_name' => $dto->guardName,
        ]);

        return $role->fresh('permissions');
    }

    public function delete(Role $role): void
    {
        $role->delete();
    }

    public function syncPermissions(Role $role, array $permissions): Role
    {
        $role->syncPermissions($permissions);

        return $role->fresh('permissions');
    }

    public function givePermissions(Role $role, array $permissions): Role
    {
        $role->givePermissionTo($permissions);

        return $role->fresh('permissions');
    }

    public function revokePermissions(Role $role, array $permissions): Role
    {
        foreach ($permissions as $permission) {
            $role->revokePermissionTo($permission);
        }

        return $role->fresh('permissions');
    }
}
