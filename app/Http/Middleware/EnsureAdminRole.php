<?php

declare(strict_types=1);

namespace App\Http\Middleware;

use App\Enums\RoleEnum;
use App\Models\User;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureAdminRole
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if (! $user instanceof User || ! self::allows($user)) {
            abort(403, 'Access denied.');
        }

        return $next($request);
    }

    public static function allows(User $user): bool
    {
        if ($user->hasAnyRole([RoleEnum::SuperAdmin->value, RoleEnum::Admin->value])) {
            return true;
        }

        if ($user->hasRole([RoleEnum::Player->value, RoleEnum::Organizer->value])) {
            return false;
        }

        $roleNames = $user->getRoleNames();

        if ($roleNames->isEmpty()) {
            return false;
        }

        $containsPortalRole = $roleNames->contains(
            static fn (mixed $role): bool => in_array(strtolower((string) $role), ['player', 'organizer'], true),
        );

        return ! $containsPortalRole;
    }
}
