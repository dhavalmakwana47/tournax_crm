<?php

declare(strict_types=1);

namespace App\Services;

use App\DTOs\RoleDTO;
use App\Enums\RoleEnum;
use App\Exceptions\RoleException;
use App\Repositories\Contracts\RoleRepositoryInterface;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Spatie\Permission\Models\Role;

class RoleService
{
    public function __construct(
        private readonly RoleRepositoryInterface $roleRepository,
    ) {}

    public function list(): Collection
    {
        return $this->roleRepository->all();
    }

    public function find(int $id): Role
    {
        return $this->roleRepository->findById($id);
    }

    public function create(RoleDTO $dto): Role
    {
        return DB::transaction(function () use ($dto): Role {
            $role = $this->roleRepository->create($dto);

            if (! empty($dto->permissions)) {
                $this->roleRepository->syncPermissions($role, $dto->permissions);
            }

            Log::info('Role created', ['role' => $role->name]);

            return $role;
        });
    }

    public function update(int $id, RoleDTO $dto): Role
    {
        return DB::transaction(function () use ($id, $dto): Role {
            $role = $this->roleRepository->findById($id);
            $role = $this->roleRepository->update($role, $dto);

            Log::info('Role updated', ['role' => $role->name]);

            return $role;
        });
    }

    public function delete(int $id): void
    {
        DB::transaction(function () use ($id): void {
            $role = $this->roleRepository->findById($id);

            if (in_array($role->name, RoleEnum::protected(), true)) {
                throw RoleException::protected($role->name);
            }

            $this->roleRepository->delete($role);

            Log::info('Role deleted', ['role' => $role->name]);
        });
    }

    public function syncPermissions(int $id, array $permissions): Role
    {
        return DB::transaction(function () use ($id, $permissions): Role {
            $role = $this->roleRepository->findById($id);
            $role = $this->roleRepository->syncPermissions($role, $permissions);

            Log::info('Permissions synced on role', ['role' => $role->name, 'permissions' => $permissions]);

            return $role;
        });
    }

    public function assignPermissions(int $id, array $permissions): Role
    {
        return DB::transaction(function () use ($id, $permissions): Role {
            $role = $this->roleRepository->findById($id);
            $role = $this->roleRepository->givePermissions($role, $permissions);

            Log::info('Permissions assigned to role', ['role' => $role->name, 'permissions' => $permissions]);

            return $role;
        });
    }

    public function removePermissions(int $id, array $permissions): Role
    {
        return DB::transaction(function () use ($id, $permissions): Role {
            $role = $this->roleRepository->findById($id);
            $role = $this->roleRepository->revokePermissions($role, $permissions);

            Log::info('Permissions removed from role', ['role' => $role->name, 'permissions' => $permissions]);

            return $role;
        });
    }
}
