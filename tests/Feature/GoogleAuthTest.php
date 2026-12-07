<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\DTOs\GoogleAuthDTO;
use App\Enums\RoleEnum;
use App\Exceptions\AuthException;
use App\Models\SubscriptionPlan;
use App\Models\User;
use App\Models\UserSubscription;
use App\Repositories\Contracts\OrganizationRepositoryInterface;
use App\Repositories\Contracts\OrganizerSubscriptionRepositoryInterface;
use App\Repositories\Contracts\UserRepositoryInterface;
use App\Services\DeviceService;
use App\Services\GoogleAuthService;
use App\Services\LoginHistoryService;
use App\Services\OrganizerSubscriptionService;
use App\Services\RazorpayService;
use Illuminate\Contracts\Auth\Authenticatable;
use Illuminate\Contracts\Auth\UserProvider;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Http;
use Laravel\Socialite\Contracts\Provider;
use Laravel\Socialite\Facades\Socialite;
use Laravel\Socialite\Two\User as SocialiteTwoUser;
use Mockery;
use Tests\TestCase;

class GoogleAuthTest extends TestCase
{
    public function test_google_redirect_gracefully_errors_when_oauth_credentials_missing(): void
    {
        config([
            'services.google.client_id'     => '',
            'services.google.client_secret' => '',
        ]);

        $response = $this->get('/portal/auth/google/redirect?role=organizer');

        $response->assertRedirect(route('portal.login', ['role' => 'organizer']));
        $response->assertSessionHasErrors('email');
    }

    public function test_google_redirect_stores_selected_role_and_redirects_to_google(): void
    {
        config([
            'services.google.client_id'     => 'test-client-id.apps.googleusercontent.com',
            'services.google.client_secret' => 'test-secret',
            'services.google.redirect'      => 'http://127.0.0.1:8000/portal/auth/google/callback',
        ]);

        $provider = Mockery::mock(Provider::class);
        $provider->shouldReceive('redirect')
            ->once()
            ->andReturn(new RedirectResponse('https://accounts.google.com/o/oauth2/auth?client_id=test'));

        Socialite::shouldReceive('driver')->once()->with('google')->andReturn($provider);

        $response = $this->get('/portal/auth/google/redirect?role=organizer');

        $response->assertRedirect('https://accounts.google.com/o/oauth2/auth?client_id=test');
        $response->assertSessionHas('portal_google_role', RoleEnum::Organizer->value);
    }

    public function test_google_auth_service_registers_new_organizer_with_org_and_free_plan(): void
    {
        $createdUser = new class extends User {
            public function hasRole($roles, ?string $guard = null): bool
            {
                return in_array(RoleEnum::Organizer->value, (array) $roles, true);
            }

            public function update(array $attributes = [], array $options = []): bool
            {
                return true;
            }
        };
        $createdUser->id = 77;
        $createdUser->email = 'esports.host@gmail.com';
        $createdUser->name = 'Arena Host';

        $userRepo = Mockery::mock(UserRepositoryInterface::class);
        $userRepo->shouldReceive('findByGoogleIdOrEmail')
            ->once()
            ->with('google-sub-77', 'esports.host@gmail.com')
            ->andReturnNull();
        $userRepo->shouldReceive('usernameExists')
            ->once()
            ->with('esports_host')
            ->andReturn(false);
        $userRepo->shouldReceive('createGoogleUserWithRole')
            ->once()
            ->withArgs(function (GoogleAuthDTO $dto, string $username, RoleEnum $role): bool {
                return $username === 'esports_host'
                    && $role === RoleEnum::Organizer
                    && $dto->googleId === 'google-sub-77';
            })
            ->andReturn($createdUser);

        $orgRepo = Mockery::mock(OrganizationRepositoryInterface::class);
        $orgRepo->shouldReceive('createDefaultForOrganizer')->once()->with($createdUser);

        $freePlan = new SubscriptionPlan(['slug' => 'free-starter', 'name' => 'Free Starter']);
        $freePlan->id = 1;

        $subRepo = Mockery::mock(OrganizerSubscriptionRepositoryInterface::class);
        $subRepo->shouldReceive('findFreePlan')->once()->andReturn($freePlan);
        $subRepo->shouldReceive('createFreeSubscription')->once()->with(77, 1)->andReturn(new UserSubscription());

        $subService = new OrganizerSubscriptionService($subRepo, new RazorpayService('test_key', 'test_secret'));

        \Illuminate\Support\Facades\DB::shouldReceive('transaction')
            ->once()
            ->andReturnUsing(static fn (\Closure $callback) => $callback());

        $service = new GoogleAuthService(
            $userRepo,
            $orgRepo,
            $subService,
            Mockery::mock(DeviceService::class),
            Mockery::mock(LoginHistoryService::class),
        );

        $dto = new GoogleAuthDTO(
            googleId:      'google-sub-77',
            email:         'esports.host@gmail.com',
            name:          'Arena Host',
            avatar:        'https://example.com/avatar.png',
            role:          RoleEnum::Organizer,
            emailVerified: true,
        );

        $user = $service->authenticatePortalUser($dto);

        $this->assertSame(77, $user->id);
    }

    public function test_google_auth_service_blocks_admin_and_mismatched_portal_roles(): void
    {
        $admin = new class extends User {
            public function isBlocked(): bool { return false; }
            public function isActive(): bool { return true; }
            public function isLocked(): bool { return false; }
            public function hasAnyRole(...$roles): bool { return true; }
        };
        $admin->id = 1;

        $userRepoAdmin = Mockery::mock(UserRepositoryInterface::class);
        $userRepoAdmin->shouldReceive('findByGoogleIdOrEmail')->once()->andReturn($admin);

        $subService = new OrganizerSubscriptionService(
            Mockery::mock(OrganizerSubscriptionRepositoryInterface::class),
            new RazorpayService('test_key', 'test_secret'),
        );

        $serviceAdmin = new GoogleAuthService(
            $userRepoAdmin,
            Mockery::mock(OrganizationRepositoryInterface::class),
            $subService,
            Mockery::mock(DeviceService::class),
            Mockery::mock(LoginHistoryService::class),
        );

        $dto = new GoogleAuthDTO(
            googleId:      'sub-1',
            email:         'admin@tournax.gg',
            name:          'Admin',
            avatar:        null,
            role:          RoleEnum::Organizer,
            emailVerified: true,
        );

        try {
            $serviceAdmin->authenticatePortalUser($dto);
            $this->fail('Expected adminPortalLoginBlocked AuthException.');
        } catch (AuthException $e) {
            $this->assertSame(403, $e->getStatusCode());
            $this->assertStringContainsString('Administrator', $e->getMessage());
        }

        // Player trying Organizer portal login is also rejected cleanly
        $player = new class extends User {
            public function isBlocked(): bool { return false; }
            public function isActive(): bool { return true; }
            public function isLocked(): bool { return false; }
            public function hasAnyRole(...$roles): bool { return false; }
            public function hasRole($roles, ?string $guard = null): bool
            {
                return in_array(RoleEnum::Player->value, (array) $roles, true);
            }
        };
        $player->id = 25;

        $userRepoPlayer = Mockery::mock(UserRepositoryInterface::class);
        $userRepoPlayer->shouldReceive('findByGoogleIdOrEmail')->once()->andReturn($player);

        $servicePlayer = new GoogleAuthService(
            $userRepoPlayer,
            Mockery::mock(OrganizationRepositoryInterface::class),
            $subService,
            Mockery::mock(DeviceService::class),
            Mockery::mock(LoginHistoryService::class),
        );

        try {
            $servicePlayer->authenticatePortalUser($dto);
            $this->fail('Expected portalRoleMismatch AuthException.');
        } catch (AuthException $e) {
            $this->assertSame(403, $e->getStatusCode());
            $this->assertStringContainsString('Organizer', $e->getMessage());
        }
    }

    public function test_google_callback_authenticates_player_and_redirects_to_player_dashboard(): void
    {
        config([
            'services.google.client_id'     => 'test-client-id.apps.googleusercontent.com',
            'services.google.client_secret' => 'test-secret',
        ]);

        $socialiteUser = (new SocialiteTwoUser())->map([
            'id'     => 'google-player-99',
            'name'   => 'ClutchPlayer',
            'email'  => 'clutch@gmail.com',
            'avatar' => 'https://example.com/p.png',
        ]);
        $socialiteUser->setRaw(['email_verified' => true]);

        $provider = Mockery::mock(Provider::class);
        $provider->shouldReceive('user')->once()->andReturn($socialiteUser);
        Socialite::shouldReceive('driver')->once()->with('google')->andReturn($provider);

        $player = new class extends User {
            public function hasRole($roles, ?string $guard = null): bool
            {
                return in_array(RoleEnum::Player->value, (array) $roles, true);
            }

            public function getRoleNames(): Collection
            {
                return collect([RoleEnum::Player->value]);
            }

            public function update(array $attributes = [], array $options = []): bool
            {
                return true;
            }
        };
        $player->id = 99;
        $player->name = 'ClutchPlayer';
        $player->email = 'clutch@gmail.com';

        Auth::guard('web')->setProvider(new class($player) implements UserProvider {
            public function __construct(private readonly User $user) {}
            public function retrieveById($identifier): ?Authenticatable { return (int) $identifier === 99 ? $this->user : null; }
            public function retrieveByToken($identifier, $token): ?Authenticatable { return null; }
            public function updateRememberToken(Authenticatable $user, $token): void {}
            public function retrieveByCredentials(array $credentials): ?Authenticatable { return null; }
            public function validateCredentials(Authenticatable $user, array $credentials): bool { return false; }
            public function rehashPasswordIfRequired(Authenticatable $user, array $credentials, bool $force = false): void {}
        });

        $googleService = Mockery::mock(GoogleAuthService::class);
        $googleService->shouldReceive('isWebOAuthConfigured')->once()->andReturn(true);
        $googleService->shouldReceive('authenticatePortalUser')
            ->once()
            ->withArgs(fn (GoogleAuthDTO $dto): bool => $dto->email === 'clutch@gmail.com' && $dto->role === RoleEnum::Player)
            ->andReturn($player);
        $this->app->instance(GoogleAuthService::class, $googleService);

        $response = $this->withSession(['portal_google_role' => RoleEnum::Player->value])
            ->get('/portal/auth/google/callback');

        $response->assertRedirect(route('player.dashboard'));
        $this->assertAuthenticatedAs($player);
    }

    public function test_mobile_google_login_rejects_mismatched_audience_token(): void
    {
        config([
            'services.google.client_id'         => 'web-client-id',
            'services.google.android_client_id' => 'android-client-id',
            'services.google.tokeninfo_url'     => 'https://oauth2.googleapis.com/tokeninfo',
        ]);

        Http::fake([
            'https://oauth2.googleapis.com/tokeninfo*' => Http::response([
                'aud'            => 'rogue-app-client-id',
                'sub'            => '12345',
                'email'          => 'player@gmail.com',
                'email_verified' => 'true',
                'name'           => 'Player One',
            ], 200),
        ]);

        $response = $this->postJson('/api/v1/auth/google', [
            'id_token' => 'fake-id-token',
            'role'     => 'player',
        ]);

        $response->assertStatus(401)
            ->assertJsonPath('success', false)
            ->assertJsonPath('message', 'Google token audience does not match this application.');
    }

    public function test_login_and_register_views_include_google_oauth_button_component(): void
    {
        $button = file_get_contents(resource_path('js/Components/Auth/GoogleAuthButton.vue'));
        $this->assertIsString($button);
        $this->assertStringContainsString('/portal/auth/google/redirect?role=', $button);

        foreach (['Login.vue', 'Register.vue'] as $page) {
            $contents = file_get_contents(resource_path("js/Pages/Auth/{$page}"));
            $this->assertIsString($contents);
            $this->assertStringContainsString('GoogleAuthButton', $contents);
        }
    }
}
