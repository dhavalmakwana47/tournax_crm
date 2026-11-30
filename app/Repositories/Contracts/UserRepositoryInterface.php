<?php

declare(strict_types=1);

namespace App\Repositories\Contracts;

use App\Models\User;
use Illuminate\Database\Eloquent\Collection;

interface UserRepositoryInterface
{
    public function searchPlayers(string $q): Collection;

    public function findByEmail(string $email): ?User;

    public function hasUnverifiedAccount(string $email, string $username): bool;

    public function markEmailVerified(User $user): void;
}
