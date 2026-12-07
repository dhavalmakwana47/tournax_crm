<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\DTOs\GoogleAuthDTO;
use App\Enums\RoleEnum;
use App\Exceptions\AuthException;
use App\Http\Requests\Auth\GooglePortalRedirectRequest;
use App\Models\User;
use App\Services\GoogleAuthService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Log;
use Laravel\Socialite\Facades\Socialite;
use Symfony\Component\HttpFoundation\RedirectResponse as SymfonyRedirectResponse;
use Throwable;

class PortalGoogleAuthController extends Controller
{
    private const SESSION_ROLE_KEY = 'portal_google_role';

    public function __construct(
        private readonly GoogleAuthService $googleAuthService,
    ) {}

    public function redirect(GooglePortalRedirectRequest $request): SymfonyRedirectResponse|RedirectResponse
    {
        $role = $this->resolvePortalRole($request->validated('role'));

        if (! $this->googleAuthService->isWebOAuthConfigured()) {
            return redirect()
                ->route('portal.login', ['role' => strtolower($role->value)])
                ->withErrors(['email' => AuthException::googleNotConfigured()->getMessage()]);
        }

        $request->session()->put(self::SESSION_ROLE_KEY, $role->value);

        return Socialite::driver('google')->redirect();
    }

    public function callback(Request $request): RedirectResponse
    {
        $storedRole = (string) $request->session()->pull(self::SESSION_ROLE_KEY, RoleEnum::Player->value);
        $role = $this->resolvePortalRole($storedRole);

        if (! $this->googleAuthService->isWebOAuthConfigured()) {
            return redirect()
                ->route('portal.login', ['role' => strtolower($role->value)])
                ->withErrors(['email' => AuthException::googleNotConfigured()->getMessage()]);
        }

        try {
            $socialiteUser = Socialite::driver('google')->user();
            $dto  = GoogleAuthDTO::fromSocialiteUser($socialiteUser, $role);
            $user = $this->googleAuthService->authenticatePortalUser($dto);
        } catch (AuthException $e) {
            return redirect()
                ->route('portal.login', ['role' => strtolower($role->value)])
                ->withErrors(['email' => $e->getMessage()]);
        } catch (Throwable $e) {
            Log::warning('Google OAuth callback failed', ['error' => $e->getMessage()]);

            return redirect()
                ->route('portal.login', ['role' => strtolower($role->value)])
                ->withErrors(['email' => 'Google sign-in was cancelled or failed. Please try again.']);
        }

        Auth::login($user, true);
        $request->session()->regenerate();
        $user->update(['web_last_activity_date' => now()]);

        return $this->redirectToPortalDashboard($user);
    }

    private function resolvePortalRole(?string $rawRole): RoleEnum
    {
        return strtolower(trim((string) $rawRole)) === 'organizer'
            ? RoleEnum::Organizer
            : RoleEnum::Player;
    }

    private function redirectToPortalDashboard(User $user): RedirectResponse
    {
        if ($user->hasRole(RoleEnum::Organizer->value)) {
            return redirect()->intended(route('organizer.dashboard'));
        }

        return redirect()->intended(route('player.dashboard'));
    }
}

