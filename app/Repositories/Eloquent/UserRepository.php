<?php

declare(strict_types=1);

namespace App\Repositories\Eloquent;

use App\DTOs\GoogleAuthDTO;
use App\DTOs\RegisterDTO;
use App\Enums\RoleEnum;
use App\Models\User;
use App\Repositories\Contracts\UserRepositoryInterface;
use Illuminate\Database\Eloquent\Collection;

class UserRepository implements UserRepositoryInterface
{
    public function findById(int $id): ?User
    {
        return User::find($id);
    }

    public function searchPlayers(string $q): Collection
    {
        return User::role(RoleEnum::Player->value)
            ->where('status', User::STATUS_ACTIVE)
            ->whereNotNull('email_verified_at')
            ->where(function ($query) use ($q): void {
                $query->where('name', 'like', "%{$q}%")
                    ->orWhere('username', 'like', "%{$q}%")
                    ->orWhere('email', 'like', "%{$q}%")
                    ->orWhereHas('gameProfiles', function ($profileQuery) use ($q): void {
                        $profileQuery->where('in_game_name', 'like', "%{$q}%")
                            ->orWhere('game_uid', 'like', "%{$q}%");
                    });
            })
            ->with([
                'gameProfiles:id,user_id,game_id,in_game_name,game_uid,preferred_role',
                'gameProfiles.game:id,name,slug',
            ])
            ->select('id', 'name', 'username', 'email', 'avatar')
            ->limit(20)
            ->get();
    }

    public function findByEmail(string $email): ?User
    {
        return User::where('email', trim(strtolower($email)))->first();
    }

    public function findUnverifiedByEmail(string $email): ?User
    {
        return User::where('email', trim(strtolower($email)))
            ->whereNull('email_verified_at')
            ->first();
    }

    public function findByGoogleIdOrEmail(string $googleId, string $email): ?User
    {
        $normalizedEmail = trim(strtolower($email));

        return User::with('roles')
            ->where(function ($query) use ($googleId, $normalizedEmail): void {
                $query->where('google_id', $googleId)
                    ->orWhere('email', $normalizedEmail);
            })
            ->first();
    }

    public function usernameExists(string $username): bool
    {
        return User::where('username', trim($username))->exists();
    }

    public function createUserWithRole(RegisterDTO $dto, RoleEnum $role): User
    {
        $user = User::create([
            'name'     => $dto->name,
            'username' => $dto->username,
            'email'    => $dto->email,
            'password' => $dto->password,
            'status'   => User::STATUS_ACTIVE,
        ]);

        $user->assignRole($role->value);

        return $user;
    }

    public function createGoogleUserWithRole(GoogleAuthDTO $dto, string $username, RoleEnum $role): User
    {
        $user = User::create([
            'name'              => mb_substr($dto->name, 0, 100),
            'username'          => $username,
            'email'             => $dto->email,
            'google_id'         => $dto->googleId,
            'avatar'            => $dto->avatar,
            'password'          => null,
            'email_verified_at' => now(),
            'status'            => User::STATUS_ACTIVE,
        ]);

        $user->assignRole($role->value);

        return $user->fresh('roles');
    }

    public function linkGoogleAccount(User $user, string $googleId, ?string $avatar, bool $verifyEmail): User
    {
        $updates = [];

        if (empty($user->google_id)) {
            $updates['google_id'] = $googleId;
        }
        if ($avatar !== null && empty($user->avatar)) {
            $updates['avatar'] = $avatar;
        }
        if ($verifyEmail && $user->email_verified_at === null) {
            $updates['email_verified_at'] = now();
        }

        if ($updates !== []) {
            $user->update($updates);
        }

        return $user->fresh('roles');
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

    public function updatePassword(User $user, string $hashedPassword): void
    {
        $user->update(['password' => $hashedPassword]);
    }
}
