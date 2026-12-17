<?php

use App\Enums\RoleEnum;
use App\Exceptions\AuthException;
use App\Exceptions\GroupException;
use App\Exceptions\MatchException;
use App\Exceptions\ScrimException;
use App\Exceptions\OtpException;
use App\Exceptions\PlanQuotaException;
use App\Exceptions\PlayerSlotClaimException;
use App\Exceptions\PointSystemException;
use App\Exceptions\SubscriptionPlanException;
use App\Exceptions\TeamException;
use App\Exceptions\TournamentCopilotException;
use App\Http\Middleware\ApiKeyMiddleware;
use App\Http\Middleware\EnsureAdminRole;
use App\Http\Middleware\EnsureOrganizerRole;
use App\Http\Middleware\HandleInertiaRequests;
use App\Http\Middleware\UpdateLastActivity;
use Illuminate\Auth\AuthenticationException;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Middleware\HandleCors;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Validation\ValidationException;
use Spatie\Permission\Exceptions\UnauthorizedException as RoleUnauthorizedException;
use Spatie\Permission\Middleware\PermissionMiddleware;
use Spatie\Permission\Middleware\RoleMiddleware;
use Spatie\Permission\Middleware\RoleOrPermissionMiddleware;
use Symfony\Component\HttpKernel\Exception\HttpExceptionInterface;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        api: __DIR__.'/../routes/api.php',
        commands: __DIR__.'/../routes/console.php',
        channels: __DIR__.'/../routes/channels.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->use([
            HandleCors::class,
        ]);

        $middleware->web(append: [
            HandleInertiaRequests::class,
            UpdateLastActivity::class.':web_last_activity_date',
        ]);

        $middleware->redirectGuestsTo(function (Request $request): string {
            if ($request->is('organizer', 'organizer/*')) {
                return route('portal.login', ['role' => 'organizer']);
            }

            if ($request->is('player', 'player/*', 'portal/*', 'tournaments/*/register', 'scrims/*/register')) {
                return route('portal.login', ['role' => 'player']);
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
            'role' => RoleMiddleware::class,
            'permission' => PermissionMiddleware::class,
            'role_or_permission' => RoleOrPermissionMiddleware::class,
            'api_key' => ApiKeyMiddleware::class,
            'admin' => EnsureAdminRole::class,
            'update_activity' => UpdateLastActivity::class,
            'organizer' => EnsureOrganizerRole::class,
        ]);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $wantsApiJson = static function (Request $request): bool {
            return $request->expectsJson() || $request->is('api/*');
        };

        $exceptions->render(function (AuthenticationException $e, Request $request) use ($wantsApiJson): ?JsonResponse {
            if (! $wantsApiJson($request)) {
                return null;
            }

            return response()->json(['success' => false, 'message' => 'Unauthenticated.'], 401);
        });

        $exceptions->render(function (RoleUnauthorizedException $e, Request $request) use ($wantsApiJson): ?JsonResponse {
            if (! $wantsApiJson($request)) {
                return null;
            }

            return response()->json([
                'success' => false,
                'message' => $e->getMessage() !== '' ? $e->getMessage() : 'You do not have the required role.',
            ], $e->getStatusCode() ?: 403);
        });

        $exceptions->render(function (HttpExceptionInterface $e, Request $request) use ($wantsApiJson): ?JsonResponse {
            if (! $wantsApiJson($request)) {
                return null;
            }

            $status = $e->getStatusCode();
            if ($status < 400) {
                return null;
            }

            $message = $e->getMessage();
            if ($message === '') {
                $message = match ($status) {
                    401 => 'Unauthenticated.',
                    403 => 'Forbidden.',
                    404 => 'Not found.',
                    422 => 'Unprocessable request.',
                    default => 'Request failed.',
                };
            }

            return response()->json([
                'success' => false,
                'message' => $message,
            ], $status);
        });

        $exceptions->render(function (AuthException $e, Request $request) use ($wantsApiJson): ?JsonResponse {
            if (! $wantsApiJson($request)) {
                return null;
            }

            return response()->json(['success' => false, 'message' => $e->getMessage()], $e->getStatusCode());
        });

        $exceptions->render(function (OtpException $e, Request $request) use ($wantsApiJson): ?JsonResponse {
            if (! $wantsApiJson($request)) {
                return null;
            }

            return response()->json(['success' => false, 'message' => $e->getMessage()], $e->getStatusCode());
        });

        $exceptions->render(function (TeamException $e, Request $request) use ($wantsApiJson): ?JsonResponse {
            if (! $wantsApiJson($request)) {
                return null;
            }

            return response()->json(['success' => false, 'message' => $e->getMessage()], $e->getStatusCode());
        });

        $exceptions->render(function (PlayerSlotClaimException $e, Request $request) use ($wantsApiJson): ?JsonResponse {
            if (! $wantsApiJson($request)) {
                return null;
            }

            return response()->json(['success' => false, 'message' => $e->getMessage()], 422);
        });

        $exceptions->render(function (GroupException $e, Request $request) use ($wantsApiJson): ?JsonResponse {
            if (! $wantsApiJson($request)) {
                return null;
            }

            return response()->json([
                'success' => false,
                'message' => $e->getMessage(),
                'warning' => $e->isWarning(),
            ], $e->getStatusCode());
        });

        $exceptions->render(function (MatchException $e, Request $request) use ($wantsApiJson): ?JsonResponse {
            if (! $wantsApiJson($request)) {
                return null;
            }

            return response()->json(['success' => false, 'message' => $e->getMessage()], $e->getStatusCode());
        });

        $exceptions->render(function (ScrimException $e, Request $request) use ($wantsApiJson): ?JsonResponse {
            if (! $wantsApiJson($request)) {
                return null;
            }

            return response()->json(['success' => false, 'message' => $e->getMessage()], $e->getStatusCode());
        });

        $exceptions->render(function (TournamentCopilotException $e, Request $request) use ($wantsApiJson): ?JsonResponse {
            if (! $wantsApiJson($request)) {
                return null;
            }

            return response()->json(['success' => false, 'message' => $e->getMessage()], $e->getStatusCode());
        });

        $exceptions->render(function (PointSystemException $e, Request $request) use ($wantsApiJson): ?JsonResponse {
            if (! $wantsApiJson($request)) {
                return null;
            }

            return response()->json([
                'success' => false,
                'message' => $e->getMessage(),
                'warning' => $e->isWarning(),
            ], $e->getStatusCode());
        });

        $exceptions->render(function (PlanQuotaException $e, Request $request) use ($wantsApiJson): ?JsonResponse {
            if (! $wantsApiJson($request)) {
                return null;
            }

            return response()->json([
                'success' => false,
                'message' => $e->getMessage(),
                'feature' => $e->getFeatureKey(),
                'upgrade_required' => true,
            ], $e->getStatusCode());
        });

        $exceptions->render(function (SubscriptionPlanException $e, Request $request) use ($wantsApiJson): ?JsonResponse {
            if (! $wantsApiJson($request)) {
                return null;
            }

            return response()->json(['success' => false, 'message' => $e->getMessage()], 422);
        });

        $exceptions->render(function (ValidationException $e, Request $request) use ($wantsApiJson): ?JsonResponse {
            if (! $wantsApiJson($request)) {
                return null;
            }
            Log::error('Validation error: '.$e->getMessage(), [
                'errors' => $e->errors(),
                'request' => $request->all(),
            ]);

            return response()->json([
                'success' => false,
                'message' => $e->getMessage(),
                'errors' => $e->errors(),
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
