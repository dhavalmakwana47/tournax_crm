<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\DTOs\RegisterDTO;
use App\Enums\RoleEnum;
use App\Exceptions\OtpException;
use App\Http\Requests\Portal\PortalLoginRequest;
use App\Http\Requests\Portal\PortalRegisterRequest;
use App\Http\Requests\Portal\PortalResendOtpRequest;
use App\Http\Requests\Portal\PortalVerifyOtpRequest;
use App\Models\User;
use App\Services\PortalAuthService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Inertia\Inertia;
use Inertia\Response as InertiaResponse;
use Symfony\Component\HttpFoundation\Response as HttpResponse;

class PortalAuthController extends Controller
{
    public function __construct(
        private readonly PortalAuthService $portalAuthService,
    ) {}

    public function loginForm(Request $request): InertiaResponse|HttpResponse
    {
        $redirect = $request->query('redirect');
        if (is_string($redirect) && str_starts_with($redirect, '/') && ! str_starts_with($redirect, '//')) {
            $request->session()->put('url.intended', $redirect);
        }

        if (Auth::check()) {
            return $this->redirectUserByRole(Auth::user());
        }

        return Inertia::render('Auth/Login', [
            'preselectedRole' => $request->query('role'),
        ]);
    }

    public function login(PortalLoginRequest $request): HttpResponse
    {
        $credentials = $request->only(['email', 'password']);

        if (! Auth::attempt($credentials, $request->boolean('remember'))) {
            return back()->withErrors(['email' => 'Invalid email or password.'])->onlyInput('email');
        }

        /** @var User $user */
        $user         = Auth::user();
        $requiredRole = $request->input('role') === 'organizer'
            ? RoleEnum::Organizer->value
            : RoleEnum::Player->value;

        if (! $user->hasRole($requiredRole)) {
            $this->clearAuthSession($request);

            return back()->withErrors([
                'email' => "Your account is not registered as an {$requiredRole}.",
            ])->onlyInput('email');
        }

        if (! $user->isEmailVerified()) {
            $this->clearAuthSession($request);
            $this->portalAuthService->sendPendingVerificationOtp($user);
            $this->storePendingOtpSession($request, $user->email, $request->string('role')->toString());

            return redirect()
                ->route('portal.verify-otp')
                ->with('error', 'Please verify your email with the 6-digit OTP sent to your inbox before signing in.');
        }

        $request->session()->regenerate();

        return $this->redirectUserByRole($user);
    }

    public function registerForm(Request $request): InertiaResponse|HttpResponse
    {
        if (Auth::check()) {
            return $this->redirectUserByRole(Auth::user());
        }

        return Inertia::render('Auth/Register', [
            'preselectedRole' => $request->query('role'),
        ]);
    }

    public function register(PortalRegisterRequest $request): RedirectResponse
    {
        $dto = RegisterDTO::fromRequest($request->validated());

        try {
            $user = $this->portalAuthService->register($dto);
            $this->storePendingOtpSession($request, $user->email, $dto->role);

            return redirect()
                ->route('portal.verify-otp')
                ->with('success', 'Account created. Enter the 6-digit OTP sent to your email to activate your portal access.');
        } catch (OtpException $e) {
            $this->storePendingOtpSession($request, $dto->email, $dto->role);

            return redirect()
                ->route('portal.verify-otp')
                ->with('error', $e->getMessage());
        }
    }

    public function verifyOtpForm(Request $request): InertiaResponse|HttpResponse
    {
        if (Auth::check()) {
            return $this->redirectUserByRole(Auth::user());
        }

        $email = (string) ($request->query('email') ?: $request->session()->get('portal_otp_email', ''));
        $role  = (string) ($request->query('role') ?: $request->session()->get('portal_otp_role', 'player'));

        return Inertia::render('Auth/VerifyOtp', [
            'email' => $email,
            'role'  => $role,
        ]);
    }

    public function verifyOtp(PortalVerifyOtpRequest $request): HttpResponse
    {
        $email = $request->string('email')->toString();

        try {
            $user = $this->portalAuthService->verifyEmailOtp(
                email: $email,
                otp:   $request->string('otp')->toString(),
            );
        } catch (OtpException $e) {
            if ($e->getStatusCode() === 409) {
                return redirect()
                    ->route('portal.login')
                    ->with('success', 'Your email is already verified. You can sign in now.');
            }

            return back()
                ->withErrors(['otp' => $e->getMessage()])
                ->onlyInput('email');
        }

        $request->session()->forget(['portal_otp_email', 'portal_otp_role']);
        Auth::login($user);
        $request->session()->regenerate();

        return $this->redirectUserByRole($user);
    }

    public function resendOtp(PortalResendOtpRequest $request): RedirectResponse
    {
        $email = $request->string('email')->toString();
        $request->session()->put('portal_otp_email', $email);

        try {
            $this->portalAuthService->resendEmailOtp($email);

            return back()->with('success', 'A new 6-digit verification OTP has been sent to your email.');
        } catch (OtpException $e) {
            if ($e->getStatusCode() === 409) {
                return redirect()
                    ->route('portal.login')
                    ->with('success', 'Your email is already verified. You can sign in now.');
            }

            return back()->withErrors(['otp' => $e->getMessage()]);
        }
    }

    private function storePendingOtpSession(Request $request, string $email, string $role): void
    {
        $request->session()->put([
            'portal_otp_email' => $email,
            'portal_otp_role'  => $role,
        ]);
    }

    private function clearAuthSession(Request $request): void
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();
    }

    private function redirectUserByRole(User $user): HttpResponse
    {
        if ($user->hasRole(RoleEnum::Organizer->value)) {
            return redirect()->intended(route('organizer.dashboard'));
        }

        if ($user->hasRole(RoleEnum::Player->value)) {
            return redirect()->intended(route('player.dashboard'));
        }

        if ($user->hasAnyRole([RoleEnum::SuperAdmin->value, RoleEnum::Admin->value])) {
            return Inertia::location(redirect()->intended(route('dashboard'))->getTargetUrl());
        }

        return redirect()->intended('/');
    }
}
