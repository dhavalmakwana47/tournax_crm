<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Enums\RoleEnum;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cache;

class PortalMobileHandoffController extends Controller
{
    private const CACHE_PREFIX = 'mobile_web_handoff:';

    public function __invoke(Request $request): RedirectResponse
    {
        $rawToken = trim((string) $request->query('token', ''));
        if ($rawToken === '' || strlen($rawToken) < 32) {
            return $this->fail('Invalid or expired sign-in link. Please try again from the app.');
        }

        /** @var array{user_id?: int, redirect?: ?string}|null $payload */
        $payload = Cache::pull(self::CACHE_PREFIX.hash('sha256', $rawToken));
        if (! is_array($payload) || empty($payload['user_id'])) {
            return $this->fail('This sign-in link has expired or was already used.');
        }

        $user = User::with('roles')->find((int) $payload['user_id']);
        if (! $user) {
            return $this->fail('Account not found.');
        }

        if ($user->isBlocked() || ! $user->isActive()) {
            return $this->fail('Your account is currently unavailable.');
        }

        if ($user->hasAnyRole([RoleEnum::SuperAdmin->value, RoleEnum::Admin->value])) {
            return $this->fail('Please sign in through the admin login page.');
        }

        Auth::guard('web')->login($user, remember: false);
        $request->session()->regenerate();

        $redirect = $this->sanitizeRedirect($payload['redirect'] ?? null);
        $target = $redirect ?? (
            $user->hasRole(RoleEnum::Organizer->value)
                ? route('organizer.dashboard')
                : route('player.dashboard')
        );

        return redirect()->to($target)->withHeaders([
            'Cache-Control' => 'no-store, no-cache, must-revalidate, private',
            'Pragma' => 'no-cache',
            'Referrer-Policy' => 'no-referrer',
        ]);
    }

    private function fail(string $message): RedirectResponse
    {
        return redirect()
            ->route('portal.login')
            ->with('error', $message)
            ->withHeaders([
                'Cache-Control' => 'no-store, no-cache, must-revalidate, private',
                'Pragma' => 'no-cache',
                'Referrer-Policy' => 'no-referrer',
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
