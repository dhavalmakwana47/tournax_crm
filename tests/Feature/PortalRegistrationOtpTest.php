<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\DTOs\RegisterDTO;
use App\Enums\RoleEnum;
use App\Exceptions\OtpException;
use App\Models\User;
use App\Repositories\Contracts\UserRepositoryInterface;
use App\Services\PortalAuthService;
use Illuminate\Contracts\Auth\Authenticatable;
use Illuminate\Contracts\Auth\UserProvider;
use Illuminate\Support\Facades\Auth;
use Mockery;
use Tests\TestCase;

class PortalRegistrationOtpTest extends TestCase
{
    private function fakeUserWithRole(string $role, bool $verified = false): User
    {
        $user = new class extends User {
            public string $assignedRole = '';
            public bool $verifiedFlag = false;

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

        $user->assignedRole  = $role;
        $user->verifiedFlag  = $verified;
        $user->id            = 42;
        $user->name          = 'Alex Mercer';
        $user->email         = 'alex@esports.test';
        $user->username      = 'alex_esports';

        return $user;
    }

    public function test_verify_otp_page_renders_with_email(): void
    {
        $response = $this->get('/portal/verify-otp?email=alex@esports.test&role=organizer');

        $response->assertStatus(200);
        $this->assertGuest();
    }

    public function test_register_does_not_auto_login_and_redirects_to_verify_otp(): void
    {
        $user = $this->fakeUserWithRole(RoleEnum::Organizer->value, verified: false);

        $repoMock = Mockery::mock(UserRepositoryInterface::class);
        $repoMock->shouldReceive('hasUnverifiedAccount')
            ->once()
            ->with('alex@esports.test', 'alex_esports')
            ->andReturn(true);
        $this->app->instance(UserRepositoryInterface::class, $repoMock);

        $serviceMock = Mockery::mock(PortalAuthService::class);
        $serviceMock->shouldReceive('register')
            ->once()
            ->with(Mockery::type(RegisterDTO::class))
            ->andReturn($user);
        $this->app->instance(PortalAuthService::class, $serviceMock);

        $response = $this->post('/portal/register', [
            'role'                  => 'organizer',
            'name'                  => 'Alex Mercer',
            'username'              => 'alex_esports',
            'email'                 => 'alex@esports.test',
            'password'              => 'StrongPass1!',
            'password_confirmation' => 'StrongPass1!',
        ]);

        $response->assertRedirect(route('portal.verify-otp'));
        $response->assertSessionHas('portal_otp_email', 'alex@esports.test');
        $response->assertSessionHas('portal_otp_role', 'organizer');
        $this->assertGuest();
    }

    public function test_verify_otp_logs_user_in_and_redirects_to_organizer_dashboard(): void
    {
        $verifiedUser = $this->fakeUserWithRole(RoleEnum::Organizer->value, verified: true);

        $serviceMock = Mockery::mock(PortalAuthService::class);
        $serviceMock->shouldReceive('verifyEmailOtp')
            ->once()
            ->with('alex@esports.test', '123456')
            ->andReturn($verifiedUser);
        $this->app->instance(PortalAuthService::class, $serviceMock);

        $response = $this->post('/portal/verify-otp', [
            'email' => 'alex@esports.test',
            'otp'   => '123456',
        ]);

        $response->assertRedirect(route('organizer.dashboard'));
        $this->assertAuthenticatedAs($verifiedUser);
    }

    public function test_invalid_otp_keeps_user_guest_and_returns_error(): void
    {
        $serviceMock = Mockery::mock(PortalAuthService::class);
        $serviceMock->shouldReceive('verifyEmailOtp')
            ->once()
            ->with('alex@esports.test', '999999')
            ->andThrow(OtpException::attemptsRemaining(2));
        $this->app->instance(PortalAuthService::class, $serviceMock);

        $response = $this->from('/portal/verify-otp')->post('/portal/verify-otp', [
            'email' => 'alex@esports.test',
            'otp'   => '999999',
        ]);

        $response->assertRedirect('/portal/verify-otp');
        $response->assertSessionHasErrors('otp');
        $this->assertGuest();
    }

    public function test_resend_otp_dispatches_service_and_returns_flash_success(): void
    {
        $serviceMock = Mockery::mock(PortalAuthService::class);
        $serviceMock->shouldReceive('resendEmailOtp')
            ->once()
            ->with('alex@esports.test');
        $this->app->instance(PortalAuthService::class, $serviceMock);

        $response = $this->from('/portal/verify-otp')->post('/portal/resend-otp', [
            'email' => 'alex@esports.test',
        ]);

        $response->assertRedirect('/portal/verify-otp');
        $response->assertSessionHas('success');
        $this->assertGuest();
    }

    public function test_unverified_user_login_redirects_to_verify_otp_and_logs_out(): void
    {
        $unverifiedUser = $this->fakeUserWithRole(RoleEnum::Organizer->value, verified: false);

        $provider = Mockery::mock(UserProvider::class);
        $provider->shouldReceive('retrieveByCredentials')
            ->once()
            ->andReturn($unverifiedUser);
        $provider->shouldReceive('validateCredentials')
            ->once()
            ->with($unverifiedUser, Mockery::type('array'))
            ->andReturn(true);
        $provider->shouldReceive('rehashPasswordIfRequired')->andReturnNull();
        $provider->shouldReceive('retrieveById')->andReturnNull();

        Auth::guard('web')->setProvider($provider);

        $serviceMock = Mockery::mock(PortalAuthService::class);
        $serviceMock->shouldReceive('sendPendingVerificationOtp')
            ->once()
            ->with($unverifiedUser);
        $this->app->instance(PortalAuthService::class, $serviceMock);

        $response = $this->post('/portal/login', [
            'email'    => 'alex@esports.test',
            'password' => 'StrongPass1!',
            'role'     => 'organizer',
        ]);

        $response->assertRedirect(route('portal.verify-otp'));
        $response->assertSessionHas('portal_otp_email', 'alex@esports.test');
        $this->assertGuest();
    }
}
