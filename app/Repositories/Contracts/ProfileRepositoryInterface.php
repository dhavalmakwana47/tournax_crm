<?php

declare(strict_types=1);

namespace App\Repositories\Contracts;

use App\Models\User;

interface ProfileRepositoryInterface
{
    public function findWithRolesAndPermissions(int $id): User;

    public function update(int $id, array $data): User;
}
