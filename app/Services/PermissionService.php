<?php

declare(strict_types=1);

namespace App\Services;

use App\DTOs\PermissionDTO;
use App\Repositories\Contracts\PermissionRepositoryInterface;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Spatie\Permission\Models\Permission;

class PermissionService
{
    public function __construct(
        private readonly PermissionRepositoryInterface $permissionRepository,
    ) {}

    public function list(): Collection
    {
        return $this->permissionRepository->all();
    }

    public function listGrouped(): array
    {
        return $this->permissionRepository->allGrouped();
    }

    public function find(int $id): Permission
    {
        return $this->permissionRepository->findById($id);
    }

    public function create(PermissionDTO $dto): Permission
    {
        return DB::transaction(function () use ($dto): Permission {
            $permission = $this->permissionRepository->create($dto);

            Log::info('Permission created', ['permission' => $permission->name]);

            return $permission;
        });
    }

    public function update(int $id, PermissionDTO $dto): Permission
    {
        return DB::transaction(function () use ($id, $dto): Permission {
            $permission = $this->permissionRepository->findById($id);
            $permission = $this->permissionRepository->update($permission, $dto);

            Log::info('Permission updated', ['permission' => $permission->name]);

            return $permission;
        });
    }

    public function delete(int $id): void
    {
        DB::transaction(function () use ($id): void {
            $permission = $this->permissionRepository->findById($id);
            $this->permissionRepository->delete($permission);

            Log::info('Permission deleted', ['permission' => $permission->name]);
        });
    }
}
