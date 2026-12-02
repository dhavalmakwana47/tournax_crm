<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Enums\NotificationType;
use App\Enums\RoleEnum;
use App\Events\PlayerNotificationBroadcast;
use App\Models\AppSetting;
use App\Models\Notification;
use App\Models\User;
use App\Repositories\Contracts\AppSettingRepositoryInterface;
use App\Repositories\Contracts\NotificationRepositoryInterface;
use App\Services\Admin\PushNotificationSettingsService;
use App\Services\Player\PlayerNotificationService;
use Illuminate\Database\Eloquent\Collection as EloquentCollection;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Gate;
use Mockery;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;
use Tests\TestCase;

class AdminPushNotificationSettingsTest extends TestCase
{
    public function test_guests_and_non_admins_cannot_access_push_notification_settings(): void
    {
        $this->get('/admin/settings/notifications')->assertRedirect('/login');
        $this->put('/admin/settings/notifications', [])->assertRedirect('/login');

        $organizer = new class extends User {
            public function hasRole($roles, ?string $guard = null): bool
            {
                return in_array(RoleEnum::Organizer->value, (array) $roles, true);
            }

            public function hasAnyRole(...$roles): bool
            {
                return false;
            }
        };
        $organizer->id = 44;
        $organizer->setRelation('roles', new EloquentCollection());

        $this->actingAs($organizer)->get('/admin/settings/notifications')->assertForbidden();
        $this->actingAs($organizer)->put('/admin/settings/notifications', [])->assertForbidden();
    }

    public function test_admin_can_view_and_toggle_pusher_live_notifications(): void
    {
        $admin = $this->fakeAdminUser();

        $repo = Mockery::mock(AppSettingRepositoryInterface::class);
        $repo->shouldReceive('getValue')
            ->with(PushNotificationSettingsService::KEY_PUSHER_ENABLED, '1')
            ->andReturn('1');
        $repo->shouldReceive('getValue')
            ->with(PushNotificationSettingsService::KEY_BROWSER_ALERTS_ENABLED, '1')
            ->andReturn('1');

        $this->app->instance(AppSettingRepositoryInterface::class, $repo);

        $this->actingAs($admin)
            ->get('/admin/settings/notifications')
            ->assertOk()
            ->assertSee('Pusher Live Push Notifications')
            ->assertSee('Real-Time Pusher Push Notifications')
            ->assertSee('Environment Diagnostics');

        $updateRepo = Mockery::mock(AppSettingRepositoryInterface::class);
        $updateRepo->shouldReceive('setValue')
            ->once()
            ->with(PushNotificationSettingsService::KEY_PUSHER_ENABLED, '0', 1)
            ->andReturn(new AppSetting(['key' => PushNotificationSettingsService::KEY_PUSHER_ENABLED, 'value' => '0']));
        $updateRepo->shouldReceive('setValue')
            ->once()
            ->with(PushNotificationSettingsService::KEY_BROWSER_ALERTS_ENABLED, '0', 1)
            ->andReturn(new AppSetting(['key' => PushNotificationSettingsService::KEY_BROWSER_ALERTS_ENABLED, 'value' => '0']));
        $updateRepo->shouldReceive('getValue')
            ->with(PushNotificationSettingsService::KEY_PUSHER_ENABLED, '1')
            ->andReturn('0');
        $updateRepo->shouldReceive('getValue')
            ->with(PushNotificationSettingsService::KEY_BROWSER_ALERTS_ENABLED, '1')
            ->andReturn('0');

        $this->app->instance(AppSettingRepositoryInterface::class, $updateRepo);

        $this->actingAs($admin)
            ->from('/admin/settings/notifications')
            ->put('/admin/settings/notifications', [])
            ->assertRedirect('/admin/settings/notifications')
            ->assertSessionHas('success');

        $rendered = $this->actingAs($admin)
            ->withSession(['success' => 'Live Pusher push notifications have been disabled (force-closed).'])
            ->get('/admin/settings/notifications')
            ->assertOk()
            ->getContent();

        $this->assertSame(
            1,
            substr_count((string) $rendered, 'Live Pusher push notifications have been disabled (force-closed).')
        );
    }

    public function test_force_disabling_pusher_stops_broadcast_events_even_when_env_keys_exist(): void
    {
        config([
            'broadcasting.default'                => 'pusher',
            'broadcasting.connections.pusher.key' => 'test-pusher-key',
        ]);

        Event::fake([PlayerNotificationBroadcast::class]);

        $settingRepo = Mockery::mock(AppSettingRepositoryInterface::class);
        $settingRepo->shouldReceive('getValue')
            ->once()
            ->with(PushNotificationSettingsService::KEY_PUSHER_ENABLED, '1')
            ->andReturn('0');

        $notifRepo = Mockery::mock(NotificationRepositoryInterface::class);
        $record = new Notification([
            'user_id'    => 25,
            'title'      => 'Test Alert',
            'message'    => 'Should save in DB without Pusher broadcast.',
            'type'       => NotificationType::TournamentUpdate,
            'action_url' => '/player/dashboard',
        ]);
        $record->id = 700;
        $record->created_at = Carbon::now();

        $notifRepo->shouldReceive('create')->once()->andReturn($record);

        $service = new PlayerNotificationService(
            $notifRepo,
            new PushNotificationSettingsService($settingRepo),
        );

        $service->dispatchToUsers(
            userIds: [25],
            type: NotificationType::TournamentUpdate,
            title: 'Test Alert',
            message: 'Should save in DB without Pusher broadcast.',
        );

        Event::assertNotDispatched(PlayerNotificationBroadcast::class);
    }

    private function fakeAdminUser(): User
    {
        $admin = new class extends User {
            public function hasRole($roles, ?string $guard = null): bool
            {
                return in_array(RoleEnum::SuperAdmin->value, (array) $roles, true);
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
        $admin->email = 'root@tournax.in';
        $admin->setRelation('roles', new EloquentCollection());

        $registrar = $this->app->make(PermissionRegistrar::class);
        $prop = new \ReflectionProperty($registrar, 'permissions');
        $prop->setAccessible(true);
        $prop->setValue($registrar, new EloquentCollection());
        Gate::before(static fn (): bool => true);

        return $admin;
    }
}

