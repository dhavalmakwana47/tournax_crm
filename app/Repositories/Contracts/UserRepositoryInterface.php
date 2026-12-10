<?php

declare(strict_types=1);

namespace App\Repositories\Contracts;

use App\DTOs\GoogleAuthDTO;
use App\DTOs\RegisterDTO;
use App\Enums\RoleEnum;
use App\Models\User;
use Illuminate\Database\Eloquent\Collection;

interface UserRepositoryInterface
{
    public function findById(int $id): ?User;

    public function searchPlayers(string $q): Collection;

    public function findByEmail(string $email): ?User;

    public function findUnverifiedByEmail(string $email): ?User;

    public function findByGoogleIdOrEmail(string $googleId, string $email): ?User;

    public function usernameExists(string $username): bool;

    public function createUserWithRole(RegisterDTO $dto, RoleEnum $role): User;

    public function createGoogleUserWithRole(GoogleAuthDTO $dto, string $username, RoleEnum $role): User;

    public function linkGoogleAccount(User $user, string $googleId, ?string $avatar, bool $verifyEmail): User;

    public function hasUnverifiedAccount(string $email, string $username): bool;

    public function markEmailVerified(User $user): void;

    public function updatePassword(User $user, string $hashedPassword): void;
}
