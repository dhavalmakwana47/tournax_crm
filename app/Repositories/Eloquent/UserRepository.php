<?php

declare(strict_types=1);

namespace App\Repositories\Eloquent;

use App\Models\User;
use App\Repositories\Contracts\UserRepositoryInterface;
use Illuminate\Database\Eloquent\Collection;

class UserRepository implements UserRepositoryInterface
{
    public function searchPlayers(string $q): Collection
    {
        return User::role('player')
            ->where('status', User::STATUS_ACTIVE)
            ->whereNotNull('email_verified_at')
            ->where(function ($query) use ($q): void {
                $query->where('username', 'like', "%{$q}%")
                      ->orWhere('email', 'like', "%{$q}%");
            })
            ->select('id', 'name', 'username', 'email')
            ->limit(20)
            ->get();
    }

    public function findByEmail(string $email): ?User
    {
        return User::where('email', trim(strtolower($email)))->first();
    }

    public function hasUnverifiedAccount(string $email, string $username): bool
    {
        return User::where('email', trim(strtolower($email)))
            ->where('username', trim($username))
            ->whereNull('email_verified_at')
            ->exists();
    }

    public function markEmailVerified(User $user): void
    {
        $user->update(['email_verified_at' => now()]);
    }
}
