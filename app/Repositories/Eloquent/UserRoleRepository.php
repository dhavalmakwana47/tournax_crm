<?php

declare(strict_types=1);

namespace App\Repositories\Eloquent;

use App\Models\User;
use App\Repositories\Contracts\UserRoleRepositoryInterface;
use Illuminate\Database\Eloquent\Collection;

class UserRoleRepository implements UserRoleRepositoryInterface
{
    public function assignRole(User $user, string $role): User
    {
        $user->assignRole($role);

        return $user->fresh('roles');
    }

    public function removeRole(User $user, string $role): User
    {
        $user->removeRole($role);

        return $user->fresh('roles');
    }

    public function syncRoles(User $user, array $roles): User
    {
        $user->syncRoles($roles);

        return $user->fresh('roles');
    }

    public function getRoles(User $user): Collection
    {
        return $user->roles;
    }

    public function getPermissions(User $user): Collection
    {
        return $user->getAllPermissions();
    }

    public function hasPermission(User $user, string $permission): bool
    {
        return $user->hasPermissionTo($permission);
    }

    public function hasRole(User $user, string $role): bool
    {
        return $user->hasRole($role);
    }
}
