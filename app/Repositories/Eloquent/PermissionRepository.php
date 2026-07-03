<?php

declare(strict_types=1);

namespace App\Repositories\Eloquent;

use App\DTOs\PermissionDTO;
use App\Repositories\Contracts\PermissionRepositoryInterface;
use Illuminate\Database\Eloquent\Collection;
use Spatie\Permission\Models\Permission;

class PermissionRepository implements PermissionRepositoryInterface
{
    public function all(): Collection
    {
        return Permission::all();
    }

    public function allGrouped(): array
    {
        return $this->all()
            ->groupBy(fn(Permission $p) => explode('.', $p->name)[0])
            ->toArray();
    }

    public function findById(int $id): Permission
    {
        return Permission::findOrFail($id);
    }

    public function create(PermissionDTO $dto): Permission
    {
        return Permission::create([
            'name'       => $dto->name,
            'guard_name' => $dto->guardName,
        ]);
    }

    public function update(Permission $permission, PermissionDTO $dto): Permission
    {
        $permission->update([
            'name'       => $dto->name,
            'guard_name' => $dto->guardName,
        ]);

        return $permission->fresh();
    }

    public function delete(Permission $permission): void
    {
        $permission->delete();
    }
}
