<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Enums\OtpPurpose;
use App\Enums\RoleEnum;
use App\Exceptions\OtpException;
use App\Http\Requests\Portal\PortalForgotPasswordRequest;
use App\Http\Requests\Portal\PortalResetPasswordRequest;
use App\Http\Requests\Portal\PortalVerifyResetOtpRequest;
use App\Models\User;
use App\Repositories\Contracts\UserRepositoryInterface;
use App\Services\ForgotPasswordService;
use App\Services\OtpService;
use Illuminate\Database\Eloquent\Collection as EloquentCollection;
use Illuminate\Support\Facades\Validator;
use Inertia\Testing\AssertableInertia as Assert;
use Mockery;
use Tests\TestCase;

class PortalForgotPasswordTest extends TestCase
{
    private function fakePortalUser(string $role, bool $verified = true, int $id = 55): User
    {
        $user = new class extends User {
            public string $assignedRole = '';
            public bool $verifiedFlag = true;

            public function hasRole($roles, ?string $guard = null): bool
            {
                return in_array($this->assignedRole, (array) $roles, true);
            }

            public function hasAnyRole(...$roles): bool
            {
                $flat = is_array($roles[0] ?? null) ? $roles[0] : $roles;

                return in_array($this->assignedRole, $flat, true);
            }

            public function getRoleNames(): \Illuminate\Support\Collection
            {
                return collect([$this->assignedRole]);
            }

            public function isEmailVerified(): bool
            {
                return $this->verifiedFlag;
            }
        };

        $user->assignedRole = $role;
        $user->verifiedFlag = $verified;
        $user->id           = $id;
        $user->name         = 'Samir Sharma';
        $user->email        = 'samir@tournax.test';
        $user->setRelation('roles', new EloquentCollection());

        return $user;
    }

    public function test_forgot_password_page_renders_for_player_and_organizer_guests(): void
    {
        $this->get('/portal/forgot-password?role=player')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Auth/ForgotPassword')
                ->where('preselectedRole', 'player')
                ->where('initialStep', 'request')
            );

        $this->get('/portal/forgot-password?role=organizer')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Auth/ForgotPassword')
                ->where('preselectedRole', 'organizer')
                ->where('initialStep', 'request')
            );

        $player = $this->fakePortalUser(RoleEnum::Player->value);
        $this->actingAs($player)
            ->get('/portal/forgot-password')
            ->assertRedirect('/player/dashboard');
    }

    public function test_portal_forgot_password_requests_enforce_validation_rules(): void
    {
        $forgotRules = (new PortalForgotPasswordRequest())->rules();
        $this->assertTrue(Validator::make(['email' => 'not-an-email', 'role' => 'admin'], $forgotRules)->fails());
        $this->assertFalse(Validator::make(['email' => 'user@tournax.test', 'role' => 'organizer'], $forgotRules)->fails());

        $verifyRules = (new PortalVerifyResetOtpRequest())->rules();
        $this->assertTrue(Validator::make(['email' => 'user@tournax.test', 'otp' => '123', 'role' => 'player'], $verifyRules)->fails());
        $this->assertFalse(Validator::make(['email' => 'user@tournax.test', 'otp' => '123456', 'role' => 'player'], $verifyRules)->fails());

        $resetRules = (new PortalResetPasswordRequest())->rules();
        $this->assertTrue(Validator::make([
            'reset_token'           => 'token',
            'role'                  => 'organizer',
            'password'              => 'weak',
            'password_confirmation' => 'weak',
        ], $resetRules)->fails());
        $this->assertFalse(Validator::make([
            'reset_token'           => 'token',
            'role'                  => 'organizer',
            'password'              => 'StrongPass1!',
            'password_confirmation' => 'StrongPass1!',
        ], $resetRules)->fails());
    }

    public function test_send_portal_otp_only_sends_for_verified_matching_player_or_organizer(): void
    {
        $organizer = $this->fakePortalUser(RoleEnum::Organizer->value, verified: true, id: 12);
        $admin = $this->fakePortalUser(RoleEnum::Admin->value, verified: true, id: 1);

        $userRepo = Mockery::mock(UserRepositoryInterface::class);
        $userRepo->shouldReceive('findByEmail')->with('samir@tournax.test')->andReturn($organizer);
        $userRepo->shouldReceive('findByEmail')->with('admin@tournax.test')->andReturn($admin);
        $userRepo->shouldReceive('findByEmail')->with('missing@tournax.test')->andReturn(null);

        $otpService = Mockery::mock(OtpService::class);
        $otpService->shouldReceive('generateAndSend')
            ->once()
            ->with($organizer, OtpPurpose::PasswordReset);

        $service = new ForgotPasswordService($otpService, $userRepo);

        // Verified Organizer succeeds
        $service->sendPortalOtp('samir@tournax.test', 'organizer');

        // Wrong role (Organizer asked under Player), Admin user, and unknown email silently no-op
        $service->sendPortalOtp('samir@tournax.test', 'player');
        $service->sendPortalOtp('admin@tournax.test', 'organizer');
        $service->sendPortalOtp('missing@tournax.test', 'player');

        $this->assertTrue(true);
    }

    public function test_portal_forgot_password_endpoints_verify_otp_and_reset_password(): void
    {
        $forgotService = Mockery::mock(ForgotPasswordService::class);
        $forgotService->shouldReceive('sendPortalOtp')
            ->once()
            ->with('samir@tournax.test', 'organizer');
        $forgotService->shouldReceive('verifyPortalOtp')
            ->once()
            ->with('samir@tournax.test', '000000', 'organizer')
            ->andThrow(OtpException::attemptsRemaining(4));
        $forgotService->shouldReceive('verifyPortalOtp')
            ->once()
            ->with('samir@tournax.test', '654321', 'organizer')
            ->andReturn('valid-reset-token-123');
        $forgotService->shouldReceive('resetPassword')
            ->once()
            ->with('valid-reset-token-123', 'NewStrong1!');

        $this->app->instance(ForgotPasswordService::class, $forgotService);

        // Step 1: Request OTP
        $this->post('/portal/forgot-password', [
            'email' => 'SAMIR@tournax.test',
            'role'  => 'organizer',
        ])
            ->assertRedirect(route('portal.forgot-password', ['role' => 'organizer']))
            ->assertSessionHas('portal_reset_email', 'samir@tournax.test')
            ->assertSessionHas('portal_reset_role', 'organizer');

        // Step 2a: Invalid OTP keeps error
        $this->from('/portal/forgot-password?role=organizer')
            ->post('/portal/forgot-password/verify-otp', [
                'email' => 'samir@tournax.test',
                'otp'   => '000000',
                'role'  => 'organizer',
            ])
            ->assertRedirect('/portal/forgot-password?role=organizer')
            ->assertSessionHasErrors('otp');

        // Step 2b: Valid OTP stores reset token in session
        $this->post('/portal/forgot-password/verify-otp', [
            'email' => 'samir@tournax.test',
            'otp'   => '654321',
            'role'  => 'organizer',
        ])
            ->assertRedirect(route('portal.forgot-password', ['role' => 'organizer']))
            ->assertSessionHas('portal_reset_token', 'valid-reset-token-123');

        // Step 3: Reset password redirects back to organizer login tab
        $this->post('/portal/reset-password', [
            'reset_token'           => 'valid-reset-token-123',
            'role'                  => 'organizer',
            'password'              => 'NewStrong1!',
            'password_confirmation' => 'NewStrong1!',
        ])
            ->assertRedirect(route('portal.login', ['role' => 'organizer']))
            ->assertSessionHas('success')
            ->assertSessionMissing('portal_reset_token');
    }
}

