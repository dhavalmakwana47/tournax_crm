<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Inertia\Inertia;
use Inertia\Response as InertiaResponse;

class PortalAuthController extends Controller
{
    /**
     * Show the portal login page.
     */
    public function loginForm(Request $request): InertiaResponse|RedirectResponse
    {
        if (Auth::check()) {
            return $this->redirectUserByRole(Auth::user());
        }

        return Inertia::render('Auth/Login', [
            'preselectedRole' => $request->query('role'),
        ]);
    }

    /**
     * Handle the portal login submission.
     */
    public function login(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'email'    => ['required', 'email'],
            'password' => ['required'],
            'role'     => ['required', 'in:player,organizer'],
        ]);

        $credentials = [
            'email'    => $data['email'],
            'password' => $data['password'],
        ];

        if (Auth::attempt($credentials, $request->boolean('remember'))) {
            $user = Auth::user();
            $requiredRole = $data['role'] === 'organizer' ? 'Organizer' : 'Player';

            if (!$user->hasRole($requiredRole)) {
                Auth::logout();
                $request->session()->invalidate();
                $request->session()->regenerateToken();

                return back()->withErrors([
                    'email' => "Your account is not registered as an {$requiredRole}.",
                ])->onlyInput('email');
            }

            $request->session()->regenerate();
            return $this->redirectUserByRole($user);
        }

        return back()->withErrors(['email' => 'Invalid email or password.'])->onlyInput('email');
    }

    /**
     * Show the portal registration page.
     */
    public function registerForm(Request $request): InertiaResponse|RedirectResponse
    {
        if (Auth::check()) {
            return $this->redirectUserByRole(Auth::user());
        }

        return Inertia::render('Auth/Register', [
            'preselectedRole' => $request->query('role'),
        ]);
    }

    /**
     * Handle the portal registration submission.
     */
    public function register(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'name'     => ['required', 'string', 'max:100'],
            'email'    => ['required', 'email', 'unique:users'],
            'password' => ['required', 'min:8', 'confirmed'],
            'role'     => ['required', 'in:player,organizer'],
        ]);

        $user = User::create([
            'name'     => $data['name'],
            'email'    => $data['email'],
            'password' => Hash::make($data['password']),
        ]);

        // Map request role to Spatie role names (Organizer / Player)
        $roleName = $data['role'] === 'organizer' ? 'Organizer' : 'Player';
        $user->assignRole($roleName);

        Auth::login($user);
        $request->session()->regenerate();

        return $this->redirectUserByRole($user);
    }

    /**
     * Redirect users to their specific layout/dashboard depending on role.
     */
    private function redirectUserByRole(User $user): RedirectResponse
    {
        if ($user->hasRole('Organizer')) {
            return redirect()->intended('/organizer/dashboard');
        }

        if ($user->hasRole('Player')) {
            return redirect()->intended('/player/dashboard');
        }

        if ($user->hasRole('Super Admin') || $user->hasRole('Admin')) {
            return redirect()->intended('/dashboard');
        }

        // Fallback for role-less user
        return redirect()->intended('/');
    }
}
