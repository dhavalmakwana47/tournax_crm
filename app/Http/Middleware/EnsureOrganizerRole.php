<?php

declare(strict_types=1);

namespace App\Http\Middleware;

use App\Enums\RoleEnum;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureOrganizerRole
{
    public function handle(Request $request, Closure $next): Response
    {
        if (! $request->user()?->hasRole(RoleEnum::Organizer->value)) {
            return response()->json(['success' => false, 'message' => 'Access denied. Organizer role required.'], 403);
        }

        return $next($request);
    }
}
