<?php

declare(strict_types=1);

namespace App\Http\Middleware;

use App\Enums\RoleEnum;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Returns 404 Not Found instead of 403/302 for anyone other than a Super Admin,
 * avoiding disclosure that sensitive internal routes exist.
 */
class EnsureSuperAdminOrNotFound
{
    public function handle(Request $request, Closure $next): Response
    {
        if (! $request->user()?->hasRole(RoleEnum::SuperAdmin->value)) {
            abort(404);
        }

        return $next($request);
    }
}

