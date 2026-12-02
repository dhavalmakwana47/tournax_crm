<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Enums\RoleEnum;
use App\Http\Middleware\EnsureAdminRole;
use App\Http\Requests\Auth\AdminLoginRequest;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class AuthController extends Controller
{
    public function loginForm(): View|RedirectResponse
    {
        if (Auth::check()) {
            /** @var User $user */
            $user = Auth::user();

            return EnsureAdminRole::allows($user)
                ? redirect('/dashboard')
                : redirect('/');
        }

        return view('auth.login');
    }

    public function login(AdminLoginRequest $request): RedirectResponse
    {
        $credentials = $request->only(['email', 'password']);

        if (! Auth::attempt($credentials, $request->boolean('remember'))) {
            return back()->withErrors(['email' => 'Invalid credentials.'])->onlyInput('email');
        }

        /** @var User $user */
        $user = Auth::user();

        if ($user->status !== null && ! $user->isActive()) {
            $this->clearAuthSession($request);

            return back()
                ->withErrors(['email' => 'Your account is inactive or blocked. Please contact support.'])
                ->onlyInput('email');
        }

        if (! EnsureAdminRole::allows($user)) {
            $this->clearAuthSession($request);

            return back()
                ->withErrors(['email' => 'Organizer and Player accounts cannot sign in to Admin Login. Please use Portal Login.'])
                ->onlyInput('email');
        }

        $request->session()->regenerate();

        return redirect()->intended('/dashboard');
    }

    public function registerForm(): RedirectResponse
    {
        return redirect()->route('portal.register');
    }

    public function register(): RedirectResponse
    {
        return redirect()->route('portal.register');
    }

    public function logout(Request $request): RedirectResponse
    {
        $user = Auth::user();
        $isPortalUser = $user instanceof User
            && ($user->hasRole(RoleEnum::Organizer->value) || $user->hasRole(RoleEnum::Player->value));

        $this->clearAuthSession($request);

        return redirect($isPortalUser ? '/portal/login' : '/login');
    }

    private function clearAuthSession(Request $request): void
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();
    }
}
