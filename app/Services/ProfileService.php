<?php

declare(strict_types=1);

namespace App\Services;

use App\DTOs\UpdatePasswordDTO;
use App\DTOs\UpdateProfileDTO;
use App\Models\User;
use App\Repositories\Contracts\ProfileRepositoryInterface;
use Illuminate\Support\Facades\Log;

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
        $payload = $dto->toArray();
        if ($payload === []) {
            return $this->getProfile($userId);
        }

        $user = $this->profileRepository->update($userId, $payload);

        Log::info('User updated profile details', ['user_id' => $userId]);

        return $user;
    }

    public function updatePassword(int $userId, UpdatePasswordDTO $dto): User
    {
        $user = $this->profileRepository->update($userId, [
            'password' => $dto->password,
        ]);

        Log::info('User updated account password', ['user_id' => $userId]);

        return $user;
    }
}
