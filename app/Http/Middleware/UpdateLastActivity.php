<?php

declare(strict_types=1);

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class UpdateLastActivity
{
    public function handle(Request $request, Closure $next, string $column = 'last_activity_date'): Response
    {
        $response = $next($request);

        $user = $request->user();

        if ($user !== null && $user->exists) {
            $targetColumn = match ($column) {
                'web_last_activity_date' => 'web_last_activity_date',
                default                  => 'last_activity_date',
            };

            $user->timestamps = false;
            $user->updateQuietly([$targetColumn => now()]);
        }

        return $response;
    }
}
