<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\DTOs\Portal\PortalForgotPasswordDTO;
use App\DTOs\Portal\PortalResetPasswordDTO;
use App\DTOs\Portal\PortalVerifyResetOtpDTO;
use App\Exceptions\AuthException;
use App\Exceptions\OtpException;
use App\Http\Requests\Portal\PortalForgotPasswordRequest;
use App\Http\Requests\Portal\PortalResetPasswordRequest;
use App\Http\Requests\Portal\PortalVerifyResetOtpRequest;
use App\Services\ForgotPasswordService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response as InertiaResponse;

class PortalForgotPasswordController extends Controller
{
    public function __construct(
        private readonly ForgotPasswordService $forgotPasswordService,
    ) {}

    public function forgotForm(Request $request): InertiaResponse
    {
        if ($request->boolean('reset_flow')) {
            $request->session()->forget([
                'portal_reset_email',
                'portal_reset_token',
            ]);
        }

        $queryRole = (string) $request->query('role', '');
        $role = in_array($queryRole, ['player', 'organizer'], true)
            ? $queryRole
            : (string) $request->session()->get('portal_reset_role', 'player');

        $email = (string) $request->session()->get('portal_reset_email', '');
        $resetToken = (string) $request->session()->get('portal_reset_token', '');

        $step = match (true) {
            $resetToken !== '' => 'reset',
            $email !== ''      => 'verify',
            default            => 'request',
        };

        return Inertia::render('Auth/ForgotPassword', [
            'preselectedRole' => in_array($role, ['player', 'organizer'], true) ? $role : 'player',
            'email'           => $email,
            'resetToken'      => $resetToken,
            'initialStep'     => $step,
        ]);
    }

    public function sendOtp(PortalForgotPasswordRequest $request): RedirectResponse
    {
        $dto = PortalForgotPasswordDTO::fromArray($request->validated());

        $this->forgotPasswordService->sendPortalOtp($dto->email, $dto->role);

        $request->session()->put([
            'portal_reset_email' => $dto->email,
            'portal_reset_role'  => $dto->role,
        ]);
        $request->session()->forget('portal_reset_token');

        return redirect()
            ->route('portal.forgot-password', ['role' => $dto->role])
            ->with('success', "If a verified {$dto->role} account exists for {$dto->email}, a 6-digit reset OTP has been sent.");
    }

    public function resendOtp(PortalForgotPasswordRequest $request): RedirectResponse
    {
        $dto = PortalForgotPasswordDTO::fromArray($request->validated());
        $request->session()->put([
            'portal_reset_email' => $dto->email,
            'portal_reset_role'  => $dto->role,
        ]);

        try {
            $this->forgotPasswordService->resendPortalOtp($dto->email, $dto->role);

            return back()->with('success', 'A new 6-digit password reset OTP has been sent to your email.');
        } catch (OtpException $e) {
            return back()->withErrors(['otp' => $e->getMessage()]);
        }
    }

    public function verifyOtp(PortalVerifyResetOtpRequest $request): RedirectResponse
    {
        $dto = PortalVerifyResetOtpDTO::fromArray($request->validated());

        try {
            $resetToken = $this->forgotPasswordService->verifyPortalOtp($dto->email, $dto->otp, $dto->role);
        } catch (AuthException $e) {
            return back()
                ->withErrors(['otp' => 'Invalid email or OTP for this portal role.'])
                ->onlyInput('email');
        } catch (OtpException $e) {
            return back()
                ->withErrors(['otp' => $e->getMessage()])
                ->onlyInput('email');
        }

        $request->session()->put([
            'portal_reset_email' => $dto->email,
            'portal_reset_role'  => $dto->role,
            'portal_reset_token' => $resetToken,
        ]);

        return redirect()
            ->route('portal.forgot-password', ['role' => $dto->role])
            ->with('success', 'OTP verified. Choose your new strong password.');
    }

    public function resetPassword(PortalResetPasswordRequest $request): RedirectResponse
    {
        $dto = PortalResetPasswordDTO::fromArray($request->validated());

        try {
            $this->forgotPasswordService->resetPassword($dto->resetToken, $dto->password);
        } catch (AuthException $e) {
            $request->session()->forget('portal_reset_token');

            return redirect()
                ->route('portal.forgot-password', ['role' => $dto->role])
                ->withErrors(['password' => $e->getMessage()]);
        }

        $request->session()->forget([
            'portal_reset_email',
            'portal_reset_role',
            'portal_reset_token',
        ]);

        return redirect()
            ->route('portal.login', ['role' => $dto->role])
            ->with('success', 'Password reset successfully. Sign in with your new password.');
    }
}

