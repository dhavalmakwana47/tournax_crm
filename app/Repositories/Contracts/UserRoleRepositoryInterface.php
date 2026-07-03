<?php

declare(strict_types=1);

namespace App\Repositories\Contracts;

use App\Models\User;
use Illuminate\Database\Eloquent\Collection;
use Spatie\Permission\Models\Permission;

interface UserRoleRepositoryInterface
{
    public function assignRole(User $user, string $role): User;

    public function removeRole(User $user, string $role): User;

    public function syncRoles(User $user, array $roles): User;

    public function getRoles(User $user): Collection;

    public function getPermissions(User $user): Collection;

    public function hasPermission(User $user, string $permission): bool;

    public function hasRole(User $user, string $role): bool;
}
