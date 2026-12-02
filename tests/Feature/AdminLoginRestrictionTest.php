<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Enums\RoleEnum;
use App\Http\Middleware\EnsureAdminRole;
use App\Models\User;
use Illuminate\Contracts\Auth\Authenticatable;
use Illuminate\Contracts\Auth\UserProvider;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class AdminLoginRestrictionTest extends TestCase
{
    public function test_admin_login_rejects_organizer_player_roleless_and_inactive_accounts(): void
    {
        $organizer = $this->makeFakeUser(10, 'org@tournax.test', [RoleEnum::Organizer->value]);
        $player = $this->makeFakeUser(11, 'player@tournax.test', [RoleEnum::Player->value]);
        $roleless = $this->makeFakeUser(12, 'norole@tournax.test', []);
        $blockedAdmin = $this->makeFakeUser(13, 'blocked@tournax.test', [RoleEnum::Admin->value], User::STATUS_BLOCKED);

        $this->useInMemoryAuthProvider([
            'org@tournax.test'     => $organizer,
            'player@tournax.test'  => $player,
            'norole@tournax.test'  => $roleless,
            'blocked@tournax.test' => $blockedAdmin,
        ]);

        foreach (['org@tournax.test', 'player@tournax.test', 'norole@tournax.test'] as $email) {
            $response = $this->from('/login')->post('/login', [
                'email'    => $email,
                'password' => 'SecretPass!123',
            ]);

            $response->assertRedirect('/login')
                ->assertSessionHasErrors('email');
            $this->assertGuest();
        }

        $blockedResponse = $this->from('/login')->post('/login', [
            'email'    => 'blocked@tournax.test',
            'password' => 'SecretPass!123',
        ]);
        $blockedResponse->assertRedirect('/login')
            ->assertSessionHasErrors('email');
        $this->assertGuest();
    }

    public function test_admin_login_allows_super_admin_and_admin_accounts(): void
    {
        $superAdmin = $this->makeFakeUser(1, 'admin@tournax.in', [RoleEnum::SuperAdmin->value]);

        $this->useInMemoryAuthProvider([
            'admin@tournax.in' => $superAdmin,
        ]);

        $response = $this->post('/login', [
            'email'    => 'admin@tournax.in',
            'password' => 'SecretPass!123',
        ]);

        $response->assertRedirect('/dashboard');
        $this->assertAuthenticatedAs($superAdmin);
    }

    public function test_admin_login_view_shows_portal_link_and_register_redirects_to_portal_register(): void
    {
        $this->get('/login')
            ->assertOk()
            ->assertSee('Admin Control Panel')
            ->assertSee('Sign in via Portal Login');

        $this->get('/register')->assertRedirect(route('portal.register'));
        $this->post('/register', ['email' => 'player@tournax.test'])->assertRedirect(route('portal.register'));
    }

    public function test_ensure_admin_role_helper_blocks_portal_and_empty_roles_and_allows_admin_roles(): void
    {
        $this->assertTrue(EnsureAdminRole::allows($this->makeFakeUser(1, 'a@tournax.in', [RoleEnum::SuperAdmin->value])));
        $this->assertTrue(EnsureAdminRole::allows($this->makeFakeUser(2, 'b@tournax.in', [RoleEnum::Admin->value])));
        $this->assertTrue(EnsureAdminRole::allows($this->makeFakeUser(3, 'c@tournax.in', ['Moderator'])));

        $this->assertFalse(EnsureAdminRole::allows($this->makeFakeUser(4, 'd@tournax.in', [RoleEnum::Organizer->value])));
        $this->assertFalse(EnsureAdminRole::allows($this->makeFakeUser(5, 'e@tournax.in', [RoleEnum::Player->value])));
        $this->assertFalse(EnsureAdminRole::allows($this->makeFakeUser(6, 'f@tournax.in', ['organizer'])));
        $this->assertFalse(EnsureAdminRole::allows($this->makeFakeUser(7, 'g@tournax.in', [])));
    }

    /**
     * @param  array<int, string>  $roles
     */
    private function makeFakeUser(int $id, string $email, array $roles, int $status = User::STATUS_ACTIVE): User
    {
        $user = new class extends User {
            /** @var array<int, string> */
            public array $fakeRoles = [];

            public function hasRole($roles, ?string $guard = null): bool
            {
                $targets = is_array($roles) ? $roles : [$roles];

                return array_intersect($this->fakeRoles, $targets) !== [];
            }

            public function hasAnyRole(...$roles): bool
            {
                $targets = is_array($roles[0] ?? null) ? $roles[0] : $roles;

                return array_intersect($this->fakeRoles, $targets) !== [];
            }

            public function getRoleNames(): Collection
            {
                return collect($this->fakeRoles);
            }
        };

        $user->id = $id;
        $user->name = 'Test User';
        $user->email = $email;
        $user->status = $status;
        $user->password = Hash::make('SecretPass!123');
        $user->fakeRoles = $roles;

        return $user;
    }

    /**
     * @param  array<string, User>  $usersByEmail
     */
    private function useInMemoryAuthProvider(array $usersByEmail): void
    {
        Auth::provider('in_memory_test', function () use ($usersByEmail): UserProvider {
            return new class($usersByEmail) implements UserProvider {
                /** @param array<string, User> $users */
                public function __construct(private array $users) {}

                public function retrieveById($identifier): ?Authenticatable
                {
                    foreach ($this->users as $user) {
                        if ((int) $user->getAuthIdentifier() === (int) $identifier) {
                            return $user;
                        }
                    }

                    return null;
                }

                public function retrieveByToken($identifier, $token): ?Authenticatable
                {
                    return null;
                }

                public function updateRememberToken(Authenticatable $user, $token): void {}

                public function retrieveByCredentials(array $credentials): ?Authenticatable
                {
                    $email = strtolower((string) ($credentials['email'] ?? ''));

                    return $this->users[$email] ?? null;
                }

                public function validateCredentials(Authenticatable $user, array $credentials): bool
                {
                    return Hash::check((string) ($credentials['password'] ?? ''), $user->getAuthPassword());
                }

                public function rehashPasswordIfRequired(Authenticatable $user, array $credentials, bool $force = false): void {}
            };
        });

        config(['auth.providers.users.driver' => 'in_memory_test']);
        Auth::forgetGuards();
    }
}

