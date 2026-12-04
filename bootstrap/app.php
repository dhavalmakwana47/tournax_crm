<?php

use App\Enums\RoleEnum;
use App\Exceptions\AuthException;
use App\Exceptions\OtpException;
use App\Exceptions\SubscriptionPlanException;
use App\Exceptions\TeamException;
use App\Exceptions\GroupException;
use App\Exceptions\MatchException;
use App\Exceptions\PlanQuotaException;
use App\Exceptions\PointSystemException;
use Illuminate\Auth\AuthenticationException;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Validation\ValidationException;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__ . '/../routes/web.php',
        api: __DIR__ . '/../routes/api.php',
        commands: __DIR__ . '/../routes/console.php',
        channels: __DIR__ . '/../routes/channels.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->use([
            \Illuminate\Http\Middleware\HandleCors::class,
        ]);

        $middleware->web(append: [
            \App\Http\Middleware\HandleInertiaRequests::class,
            \App\Http\Middleware\UpdateLastActivity::class . ':web_last_activity_date',
        ]);

        $middleware->redirectGuestsTo(function (Request $request): string {
            if ($request->is('organizer', 'organizer/*')) {
                return route('portal.login', ['role' => 'organizer']);
            }

            if ($request->is('player', 'player/*', 'portal/*')) {
                return route('portal.login');
            }

            return route('login');
        });

        $middleware->redirectUsersTo(function (Request $request): string {
            $user = $request->user();

            if ($user?->hasRole(RoleEnum::Organizer->value)) {
                return route('organizer.dashboard');
            }

            if ($user?->hasRole(RoleEnum::Player->value)) {
                return route('player.dashboard');
            }

            if ($user?->hasAnyRole([RoleEnum::SuperAdmin->value, RoleEnum::Admin->value])) {
                return route('dashboard');
            }

            return '/';
        });

        $middleware->alias([
            'role'               => \Spatie\Permission\Middleware\RoleMiddleware::class,
            'permission'         => \Spatie\Permission\Middleware\PermissionMiddleware::class,
            'role_or_permission' => \Spatie\Permission\Middleware\RoleOrPermissionMiddleware::class,
            'api_key'            => \App\Http\Middleware\ApiKeyMiddleware::class,
            'admin'              => \App\Http\Middleware\EnsureAdminRole::class,
            'update_activity'    => \App\Http\Middleware\UpdateLastActivity::class,
            'organizer'          => \App\Http\Middleware\EnsureOrganizerRole::class,
        ]);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->render(function (AuthenticationException $e, Request $request): ?\Illuminate\Http\JsonResponse {
            if (! $request->expectsJson()) return null;
            return response()->json(['success' => false, 'message' => 'Unauthenticated.'], 401);
        });

        $exceptions->render(function (AuthException $e, Request $request): ?\Illuminate\Http\JsonResponse {
            if (! $request->expectsJson()) return null;
            return response()->json(['success' => false, 'message' => $e->getMessage()], $e->getStatusCode());
        });

        $exceptions->render(function (OtpException $e, Request $request): ?\Illuminate\Http\JsonResponse {
            if (! $request->expectsJson()) return null;
            return response()->json(['success' => false, 'message' => $e->getMessage()], $e->getStatusCode());
        });

        $exceptions->render(function (TeamException $e, Request $request): ?\Illuminate\Http\JsonResponse {
            if (! $request->expectsJson()) return null;
            return response()->json(['success' => false, 'message' => $e->getMessage()], $e->getStatusCode());
        });

        $exceptions->render(function (GroupException $e, Request $request): ?\Illuminate\Http\JsonResponse {
            if (! $request->expectsJson()) return null;
            return response()->json([
                'success' => false,
                'message' => $e->getMessage(),
                'warning' => $e->isWarning(),
            ], $e->getStatusCode());
        });

        $exceptions->render(function (MatchException $e, Request $request): ?\Illuminate\Http\JsonResponse {
            if (! $request->expectsJson()) return null;
            return response()->json(['success' => false, 'message' => $e->getMessage()], $e->getStatusCode());
        });

        $exceptions->render(function (PointSystemException $e, Request $request): ?\Illuminate\Http\JsonResponse {
            if (! $request->expectsJson()) return null;
            return response()->json([
                'success' => false,
                'message' => $e->getMessage(),
                'warning' => $e->isWarning(),
            ], $e->getStatusCode());
        });

        $exceptions->render(function (PlanQuotaException $e, Request $request): ?\Illuminate\Http\JsonResponse {
            if (! $request->expectsJson()) return null;
            return response()->json([
                'success'          => false,
                'message'          => $e->getMessage(),
                'feature'          => $e->getFeatureKey(),
                'upgrade_required' => true,
            ], $e->getStatusCode());
        });

        $exceptions->render(function (SubscriptionPlanException $e, Request $request): ?\Illuminate\Http\JsonResponse {
            if (! $request->expectsJson()) return null;
            return response()->json(['success' => false, 'message' => $e->getMessage()], 422);
        });

        $exceptions->render(function (ValidationException $e, Request $request): ?\Illuminate\Http\JsonResponse {
            if (! $request->expectsJson()) return null;
            Log::error('Validation error: ' . $e->getMessage(), [
                'errors' => $e->errors(),
                'request' => $request->all(),
            ]);
            return response()->json([
                'success' => false,
                'message' => $e->getMessage(),
                'errors'  => $e->errors(),
            ], 422);
        });
    })
    ->booted(function (): void {
        RateLimiter::for('login', function (Request $request): Limit {
            return Limit::perMinute(10)->by($request->ip());
        });

        RateLimiter::for('register', function (Request $request): Limit {
            return Limit::perMinute(5)->by($request->ip());
        });

        RateLimiter::for('otp', function (Request $request): Limit {
            return Limit::perMinute(10)->by($request->input('email', $request->ip()));
        });
    })
    ->create();
