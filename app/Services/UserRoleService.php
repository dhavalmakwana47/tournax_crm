<?php

declare(strict_types=1);

namespace App\Services;

use App\Models\User;
use App\Repositories\Contracts\UserRoleRepositoryInterface;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class UserRoleService
{
    public function __construct(
        private readonly UserRoleRepositoryInterface $userRoleRepository,
    ) {}

    public function assignRole(User $user, string $role): User
    {
        return DB::transaction(function () use ($user, $role): User {
            $user = $this->userRoleRepository->assignRole($user, $role);

            Log::info('Role assigned to user', ['user' => $user->id, 'role' => $role]);

            return $user;
        });
    }

    public function removeRole(User $user, string $role): User
    {
        return DB::transaction(function () use ($user, $role): User {
            $user = $this->userRoleRepository->removeRole($user, $role);

            Log::info('Role removed from user', ['user' => $user->id, 'role' => $role]);

            return $user;
        });
    }

    public function syncRoles(User $user, array $roles): User
    {
        return DB::transaction(function () use ($user, $roles): User {
            $user = $this->userRoleRepository->syncRoles($user, $roles);

            Log::info('Roles synced for user', ['user' => $user->id, 'roles' => $roles]);

            return $user;
        });
    }

    public function getRoles(User $user): Collection
    {
        return $this->userRoleRepository->getRoles($user);
    }

    public function getPermissions(User $user): Collection
    {
        return $this->userRoleRepository->getPermissions($user);
    }

    public function hasPermission(User $user, string $permission): bool
    {
        return $this->userRoleRepository->hasPermission($user, $permission);
    }

    public function hasRole(User $user, string $role): bool
    {
        return $this->userRoleRepository->hasRole($user, $role);
    }
}
