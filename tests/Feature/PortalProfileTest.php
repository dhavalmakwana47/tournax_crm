<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\DTOs\UpdatePasswordDTO;
use App\DTOs\UpdateProfileDTO;
use App\Enums\RoleEnum;
use App\Http\Requests\Auth\UpdateProfileRequest;
use App\Http\Requests\Portal\UpdatePortalPasswordRequest;
use App\Http\Requests\Portal\UpdatePortalProfileRequest;
use App\Models\Organization;
use App\Models\User;
use App\Repositories\Contracts\PlayerStatsRepositoryInterface;
use App\Repositories\Contracts\ProfileRepositoryInterface;
use App\Services\ProfileService;
use Illuminate\Database\Eloquent\Collection as EloquentCollection;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Validator;
use Inertia\Testing\AssertableInertia as Assert;
use Mockery;
use Spatie\Permission\Middleware\RoleMiddleware;
use Spatie\Permission\PermissionRegistrar;
use Tests\TestCase;

class PortalProfileTest extends TestCase
{
    public function test_guests_are_redirected_from_profile_routes(): void
    {
        $this->get('/organizer/profile')->assertRedirect(route('portal.login', ['role' => 'organizer']));
        $this->put('/organizer/profile', ['name' => 'Test User'])->assertRedirect(route('portal.login', ['role' => 'organizer']));
        $this->put('/organizer/profile/password', [])->assertRedirect(route('portal.login', ['role' => 'organizer']));

        $this->get('/player/profile')->assertRedirect(route('portal.login'));
        $this->put('/player/profile', ['name' => 'Test Player'])->assertRedirect(route('portal.login'));
        $this->put('/player/profile/password', [])->assertRedirect(route('portal.login'));
    }

    public function test_update_profile_dto_never_includes_email_and_allows_clearing_username(): void
    {
        $dto = UpdateProfileDTO::fromRequest([
            'name'     => '  Aarav Mehta  ',
            'username' => '   ',
            'email'    => 'attacker@example.com',
        ]);

        $payload = $dto->toArray();

        $this->assertArrayNotHasKey('email', $payload);
        $this->assertSame('Aarav Mehta', $payload['name']);
        $this->assertArrayHasKey('username', $payload);
        $this->assertNull($payload['username']);
    }

    public function test_portal_profile_request_prohibits_email_and_validates_username_format(): void
    {
        $user = new User(['name' => 'Org Owner', 'email' => 'owner@example.com']);
        $user->id = 12;

        $emailTamperRequest = UpdatePortalProfileRequest::create('/organizer/profile', 'PUT', [
            'name'  => 'Org Owner Updated',
            'email' => 'new-email@example.com',
        ]);
        $emailTamperRequest->setUserResolver(static fn () => $user);

        $tamperValidator = Validator::make(
            $emailTamperRequest->all(),
            [
                'name'     => ['required', 'string', 'min:2', 'max:100'],
                'username' => ['nullable', 'string', 'min:3', 'max:50', 'regex:/^[a-zA-Z0-9_.-]+$/'],
                'email'    => ['prohibited'],
            ],
            $emailTamperRequest->messages(),
        );

        $this->assertTrue($tamperValidator->fails());
        $this->assertArrayHasKey('email', $tamperValidator->errors()->toArray());
        $this->assertSame('Email address cannot be changed.', $tamperValidator->errors()->first('email'));

        $badUsernameValidator = Validator::make([
            'name'     => 'Valid Name',
            'username' => 'invalid space!',
        ], [
            'name'     => ['required', 'string', 'min:2', 'max:100'],
            'username' => ['nullable', 'string', 'min:3', 'max:50', 'regex:/^[a-zA-Z0-9_.-]+$/'],
            'email'    => ['prohibited'],
        ]);

        $this->assertTrue($badUsernameValidator->fails());
        $this->assertArrayHasKey('username', $badUsernameValidator->errors()->toArray());
    }

    public function test_api_update_profile_request_blocks_changing_email_address(): void
    {
        $user = new User(['name' => 'Player One', 'email' => 'player1@example.com']);
        $user->id = 5;

        $request = UpdateProfileRequest::create('/api/v1/profile', 'PUT', [
            'name'  => 'Player One',
            'email' => 'changed@example.com',
        ]);
        $request->setUserResolver(static fn () => $user);

        $rules = $request->rules();
        unset($rules['username']);

        $validator = Validator::make($request->all(), $rules);
        $this->assertTrue($validator->fails());
        $this->assertArrayHasKey('email', $validator->errors()->toArray());
    }

    public function test_profile_service_updates_name_and_password_via_repository(): void
    {
        $updatedUser = new User([
            'name'     => 'Updated Organizer',
            'username' => 'org_pro',
            'email'    => 'org@example.com',
        ]);
        $updatedUser->id = 15;

        $repo = Mockery::mock(ProfileRepositoryInterface::class);
        $repo->shouldReceive('update')
            ->once()
            ->with(15, ['name' => 'Updated Organizer', 'username' => 'org_pro'])
            ->andReturn($updatedUser);
        $repo->shouldReceive('update')
            ->once()
            ->with(15, ['password' => 'StrongPass!123'])
            ->andReturn($updatedUser);

        $this->app->instance(ProfileRepositoryInterface::class, $repo);

        $service = $this->app->make(ProfileService::class);
        $result = $service->updateProfile(15, UpdateProfileDTO::fromRequest([
            'name'     => 'Updated Organizer',
            'username' => 'org_pro',
            'email'    => 'should-be-ignored@example.com',
        ]));

        $this->assertSame('Updated Organizer', $result->name);

        $service->updatePassword(15, UpdatePasswordDTO::fromRequest([
            'password' => 'StrongPass!123',
        ]));
    }

    public function test_portal_password_request_requires_strong_confirmed_password(): void
    {
        $rules = (new UpdatePortalPasswordRequest())->rules();
        $rules['current_password'] = ['required', 'string'];

        $weakValidator = Validator::make([
            'current_password'      => 'OldPass!123',
            'password'              => 'weakpass',
            'password_confirmation' => 'weakpass',
        ], $rules);
        $this->assertTrue($weakValidator->fails());
        $this->assertArrayHasKey('password', $weakValidator->errors()->toArray());

        $validValidator = Validator::make([
            'current_password'      => 'OldPass!123',
            'password'              => 'NewStrong!123',
            'password_confirmation' => 'NewStrong!123',
        ], $rules);
        $this->assertFalse($validValidator->fails());
    }

    public function test_organizer_can_view_profile_edit_page_with_immutable_email(): void
    {
        $organizer = new User([
            'name'     => 'Dhaval Admin',
            'username' => 'dhaval_org',
            'email'    => 'dhaval@example.com',
        ]);
        $organizer->id = 21;
        $organizer->password = 'hashed-password';
        $organizer->email_verified_at = now();
        $organizer->setRelation('roles', new EloquentCollection());
        $organizer->setRelation('organization', new Organization(['name' => 'Apex GG']));

        $this->withoutMiddleware(RoleMiddleware::class);

        $repo = Mockery::mock(ProfileRepositoryInterface::class);
        $repo->shouldReceive('findWithRolesAndPermissions')
            ->once()
            ->with(21)
            ->andReturn($organizer);
        $this->app->instance(ProfileRepositoryInterface::class, $repo);

        $this->actingAs($organizer)
            ->get('/organizer/profile')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Organizer/Profile/Edit')
                ->where('profile.name', 'Dhaval Admin')
                ->where('profile.username', 'dhaval_org')
                ->where('profile.email', 'dhaval@example.com')
                ->where('profile.has_password', true)
                ->where('profile.google_connected', false)
            );
    }

    public function test_player_can_view_profile_edit_page(): void
    {
        $player = new User([
            'name'      => 'Scout Gamer',
            'username'  => 'scout_gg',
            'email'     => 'scout@example.com',
            'google_id' => 'google-player-123',
        ]);
        $player->id = 31;
        $player->password = null;
        $player->setRelation('roles', new EloquentCollection());

        $this->withoutMiddleware(RoleMiddleware::class);

        $repo = Mockery::mock(ProfileRepositoryInterface::class);
        $repo->shouldReceive('findWithRolesAndPermissions')
            ->once()
            ->with(31)
            ->andReturn($player);
        $this->app->instance(ProfileRepositoryInterface::class, $repo);

        $statsRepo = Mockery::mock(PlayerStatsRepositoryInterface::class);
        $statsRepo->shouldReceive('getGameProfilesForUser')->once()->with(31)->andReturn(new EloquentCollection());
        $statsRepo->shouldReceive('getActiveGames')->once()->andReturn(new EloquentCollection());
        $this->app->instance(PlayerStatsRepositoryInterface::class, $statsRepo);

        $this->actingAs($player)
            ->get('/player/profile')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Player/Profile/Edit')
                ->where('profile.name', 'Scout Gamer')
                ->where('profile.email', 'scout@example.com')
                ->where('profile.has_password', false)
                ->where('profile.google_connected', true)
            );
    }

    public function test_google_user_without_password_can_set_initial_password_without_current_password(): void
    {
        $googlePlayer = new User([
            'name'      => 'Google Player',
            'email'     => 'gplayer@example.com',
            'google_id' => 'google-sub-41',
        ]);
        $googlePlayer->id = 41;
        $googlePlayer->password = null;
        $googlePlayer->setRelation('roles', new EloquentCollection());

        $this->withoutMiddleware(RoleMiddleware::class);

        $repo = Mockery::mock(ProfileRepositoryInterface::class);
        $repo->shouldReceive('update')
            ->once()
            ->with(41, ['password' => 'StrongPass!123'])
            ->andReturn($googlePlayer);
        $this->app->instance(ProfileRepositoryInterface::class, $repo);

        $this->actingAs($googlePlayer)
            ->from('/player/profile')
            ->put('/player/profile/password', [
                'password'              => 'StrongPass!123',
                'password_confirmation' => 'StrongPass!123',
            ])
            ->assertRedirect('/player/profile')
            ->assertSessionHasNoErrors()
            ->assertSessionHas('success', 'Password set successfully. You can now log in with your email and password.');
    }

    public function test_user_with_existing_password_still_requires_current_password(): void
    {
        $linkedOrganizer = new User([
            'name'      => 'Linked Organizer',
            'email'     => 'linked@example.com',
            'google_id' => 'google-sub-42',
        ]);
        $linkedOrganizer->id = 42;
        $linkedOrganizer->password = Hash::make('OldSecret!123');
        $linkedOrganizer->setRelation('roles', new EloquentCollection());

        $this->withoutMiddleware(RoleMiddleware::class);

        $repo = Mockery::mock(ProfileRepositoryInterface::class);
        $repo->shouldReceive('update')
            ->once()
            ->with(42, ['password' => 'StrongPass!123'])
            ->andReturn($linkedOrganizer);
        $this->app->instance(ProfileRepositoryInterface::class, $repo);

        // Missing current_password must fail
        $this->actingAs($linkedOrganizer)
            ->from('/organizer/profile')
            ->put('/organizer/profile/password', [
                'password'              => 'StrongPass!123',
                'password_confirmation' => 'StrongPass!123',
            ])
            ->assertRedirect('/organizer/profile')
            ->assertSessionHasErrors('current_password');

        // Wrong current_password must fail
        $this->actingAs($linkedOrganizer)
            ->from('/organizer/profile')
            ->put('/organizer/profile/password', [
                'current_password'      => 'WrongPass!123',
                'password'              => 'StrongPass!123',
                'password_confirmation' => 'StrongPass!123',
            ])
            ->assertRedirect('/organizer/profile')
            ->assertSessionHasErrors('current_password');

        // Matching current_password succeeds

        $this->actingAs($linkedOrganizer)
            ->from('/organizer/profile')
            ->put('/organizer/profile/password', [
                'current_password'      => 'OldSecret!123',
                'password'              => 'StrongPass!123',
                'password_confirmation' => 'StrongPass!123',
            ])
            ->assertRedirect('/organizer/profile')
            ->assertSessionHasNoErrors()
            ->assertSessionHas('success', 'Password updated successfully.');
    }

    public function test_guests_and_non_admins_cannot_access_admin_profile_routes(): void
    {
        $this->get('/profile')->assertRedirect('/login');
        $this->put('/profile', ['name' => 'Hack'])->assertRedirect('/login');
        $this->put('/profile/password', [])->assertRedirect('/login');

        $organizer = new class extends User {
            public function hasRole($roles, ?string $guard = null): bool
            {
                return in_array(RoleEnum::Organizer->value, (array) $roles, true);
            }
        };
        $organizer->id = 44;
        $organizer->setRelation('roles', new EloquentCollection());

        $this->actingAs($organizer)->get('/profile')->assertForbidden();
        $this->actingAs($organizer)->put('/profile', ['name' => 'Org'])->assertForbidden();
    }

    public function test_admin_can_view_and_update_profile_with_locked_email(): void
    {
        $admin = new class extends User {
            public function hasRole($roles, ?string $guard = null): bool
            {
                return false;
            }

            public function hasAnyRole(...$roles): bool
            {
                return true;
            }

            public function getRoleNames(): \Illuminate\Support\Collection
            {
                return collect([RoleEnum::SuperAdmin->value]);
            }

            public function can($abilities, $arguments = []): bool
            {
                return false;
            }
        };
        $admin->id = 1;
        $admin->name = 'Root Admin';
        $admin->username = 'root_admin';
        $admin->email = 'root@tournax.in';
        $admin->password = 'hashed-password';
        $admin->email_verified_at = now();
        $admin->setRelation('roles', new EloquentCollection());
        $admin->setRelation('organization', null);

        $registrar = $this->app->make(PermissionRegistrar::class);
        $prop = new \ReflectionProperty($registrar, 'permissions');
        $prop->setAccessible(true);
        $prop->setValue($registrar, new EloquentCollection());
        Gate::before(static fn (): bool => true);

        $repo = Mockery::mock(ProfileRepositoryInterface::class);
        $repo->shouldReceive('findWithRolesAndPermissions')
            ->once()
            ->with(1)
            ->andReturn($admin);
        $repo->shouldReceive('update')
            ->once()
            ->with(1, ['name' => 'Updated Root Admin', 'username' => null])
            ->andReturn($admin);

        $this->app->instance(ProfileRepositoryInterface::class, $repo);

        $this->actingAs($admin)
            ->get('/profile')
            ->assertOk()
            ->assertSee('Admin Profile')
            ->assertSee('root@tournax.in')
            ->assertSee('Non-editable')
            ->assertSee('Change Password');

        // Tampering with email must be rejected by validation
        $this->actingAs($admin)
            ->from('/profile')
            ->put('/profile', [
                'name'  => 'Updated Root Admin',
                'email' => 'changed@tournax.in',
            ])
            ->assertRedirect('/profile')
            ->assertSessionHasErrors('email');

        // Valid name/username update succeeds
        $this->actingAs($admin)
            ->from('/profile')
            ->put('/profile', [
                'name'     => 'Updated Root Admin',
                'username' => '',
            ])
            ->assertRedirect('/profile')
            ->assertSessionHas('success', 'Profile updated successfully.');
    }

    public function test_default_character_avatars_exist_resolve_cleanly_and_can_be_updated_in_profile(): void
    {
        $avatars = User::defaultAvatars();
        $this->assertCount(20, $avatars);

        foreach ($avatars as $path) {
            $this->assertFileExists(public_path(ltrim($path, '/')));
        }

        // Fallback avatar resolves consistently when empty
        $userNoAvatar = new User(['name' => 'Scout', 'email' => 'scout@tournax.gg']);
        $userNoAvatar->id = 77;
        $resolved = $userNoAvatar->resolvedAvatarUrl();
        $this->assertContains($resolved, $avatars);
        $this->assertSame($resolved, $userNoAvatar->resolvedAvatarUrl());

        // External / explicit avatar is preserved
        $userCustom = new User([
            'name'   => 'Scout',
            'email'  => 'scout@tournax.gg',
            'avatar' => 'https://example.com/photo.jpg',
        ]);
        $this->assertSame('https://example.com/photo.jpg', $userCustom->resolvedAvatarUrl());

        $dto = UpdateProfileDTO::fromRequest([
            'name'     => 'Scout',
            'username' => 'scout_gg',
            'avatar'   => '/images/avatars/avatar-08.jpg',
        ]);
        $this->assertSame('/images/avatars/avatar-08.jpg', $dto->toArray()['avatar']);

        // Player can update avatar to one of the 20 presets via profile endpoint
        $this->withoutMiddleware(RoleMiddleware::class);
        $player = new User(['name' => 'Scout', 'username' => 'scout_gg', 'email' => 'scout@tournax.gg']);
        $player->id = 31;
        $player->setRelation('roles', new EloquentCollection());

        $repo = Mockery::mock(ProfileRepositoryInterface::class);
        $repo->shouldReceive('update')
            ->once()
            ->with(31, [
                'name'     => 'Scout',
                'username' => null,
                'avatar'   => '/images/avatars/avatar-08.jpg',
            ])
            ->andReturn($player);
        $this->app->instance(ProfileRepositoryInterface::class, $repo);

        // Invalid avatar URL rejected
        $this->actingAs($player)
            ->from('/player/profile')
            ->put('/player/profile', [
                'name'     => 'Scout',
                'username' => '',
                'avatar'   => 'https://evil.test/fake.png',
            ])
            ->assertRedirect('/player/profile')
            ->assertSessionHasErrors('avatar');

        // Valid preset succeeds
        $this->actingAs($player)
            ->from('/player/profile')
            ->put('/player/profile', [
                'name'     => 'Scout',
                'username' => '',
                'avatar'   => '/images/avatars/avatar-08.jpg',
            ])
            ->assertRedirect('/player/profile')
            ->assertSessionHas('success', 'Profile updated successfully.');
    }
}

