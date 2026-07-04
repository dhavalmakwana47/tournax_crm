<?php

declare(strict_types=1);

namespace App\Services;

use App\DTOs\UpdateProfileDTO;
use App\Models\User;
use App\Repositories\Contracts\ProfileRepositoryInterface;

class ProfileService
{
    public function __construct(
        private readonly ProfileRepositoryInterface $profileRepository,
    ) {}

    public function getProfile(int $userId): User
    {
        return $this->profileRepository->findWithRolesAndPermissions($userId);
    }

    public function updateProfile(int $userId, UpdateProfileDTO $dto): User
    {
        return $this->profileRepository->update($userId, $dto->toArray());
    }
}
