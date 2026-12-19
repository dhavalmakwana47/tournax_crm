<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api;

use App\Enums\RoleEnum;
use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Str;

class WebHandoffController extends Controller
{
    private const TTL_SECONDS = 60;
    private const CACHE_PREFIX = 'mobile_web_handoff:';

    public function __invoke(Request $request): JsonResponse
    {
        /** @var User|null $user */
        $user = $request->user();
        if (! $user) {
            return response()->json([
                'success' => false,
                'message' => 'Unauthenticated.',
            ], 401);
        }

        if ($user->isBlocked()) {
            return response()->json([
                'success' => false,
                'message' => 'Your account is blocked.',
            ], 403);
        }

        if (! $user->isActive()) {
            return response()->json([
                'success' => false,
                'message' => 'Your account is inactive.',
            ], 403);
        }

        if ($user->hasAnyRole([RoleEnum::SuperAdmin->value, RoleEnum::Admin->value])) {
            return response()->json([
                'success' => false,
                'message' => 'Web handoff is only available for Player and Organizer accounts.',
            ], 403);
        }

        $redirect = $this->sanitizeRedirect($request->input('redirect'));
        $rawToken = Str::random(64);
        $tokenHash = hash('sha256', $rawToken);

        Cache::put(
            self::CACHE_PREFIX.$tokenHash,
            [
                'user_id' => (int) $user->id,
                'redirect' => $redirect,
            ],
            now()->addSeconds(self::TTL_SECONDS),
        );

        $url = $request->getSchemeAndHttpHost().'/auth/mobile-handoff?token='.urlencode($rawToken);

        return response()->json([
            'success' => true,
            'message' => 'Web login link generated.',
            'data' => [
                'url' => $url,
                'expires_in' => self::TTL_SECONDS,
            ],
        ]);
    }

    private function sanitizeRedirect(mixed $redirect): ?string
    {
        if (! is_string($redirect)) {
            return null;
        }

        $trimmed = trim($redirect);
        if ($trimmed === '' || ! str_starts_with($trimmed, '/') || str_starts_with($trimmed, '//')) {
            return null;
        }

        if (preg_match('/[\r\n\\\\]/', $trimmed) === 1) {
            return null;
        }

        return $trimmed;
    }
}
