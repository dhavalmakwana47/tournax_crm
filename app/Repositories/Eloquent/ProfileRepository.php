<?php

declare(strict_types=1);

namespace App\Repositories\Eloquent;

use App\Models\User;
use App\Repositories\Contracts\ProfileRepositoryInterface;

class ProfileRepository implements ProfileRepositoryInterface
{
    public function findWithRolesAndPermissions(int $id): User
    {
        /** @var User */
        return User::with(['roles', 'organization.links'])->findOrFail($id);
    }

    public function update(int $id, array $data): User
    {
        /** @var User */
        $user = User::findOrFail($id);
        $user->update($data);

        return $user->load(['roles', 'organization.links']);
    }
}
