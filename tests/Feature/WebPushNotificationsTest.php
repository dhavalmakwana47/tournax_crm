<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\DTOs\Player\StorePushSubscriptionDTO;
use App\Enums\NotificationType;
use App\Jobs\SendWebPushNotificationJob;
use App\Models\Notification;
use App\Models\PushSubscription;
use App\Models\User;
use App\Repositories\Contracts\NotificationRepositoryInterface;
use App\Repositories\Contracts\PushSubscriptionRepositoryInterface;
use App\Services\Admin\PushNotificationSettingsService;
use App\Services\Player\PlayerNotificationService;
use App\Services\Player\WebPushService;
use App\Services\TournamentRegistrationService;
use App\Repositories\Contracts\AppSettingRepositoryInterface;
use Illuminate\Database\Eloquent\Collection as EloquentCollection;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Bus;
use Illuminate\Support\Facades\Event;
use Inertia\Testing\AssertableInertia as Assert;
use Minishlink\WebPush\MessageSentReport;
use Minishlink\WebPush\WebPush;
use Mockery;
use Spatie\Permission\Middleware\RoleMiddleware;
use Tests\TestCase;

class WebPushNotificationsTest extends TestCase
{
    public function test_guests_and_non_players_cannot_manage_web_push_subscriptions(): void
    {
        $this->postJson('/player/push-subscriptions', [])->assertUnauthorized();
        $this->deleteJson('/player/push-subscriptions', [])->assertUnauthorized();
        $this->postJson('/player/push-subscriptions/test')->assertUnauthorized();

        $organizer = new class extends User {
            public function hasAnyRole(...$roles): bool
            {
                return false;
            }

            public function hasRole($roles, ?string $guard = null): bool
            {
                return false;
            }
        };
        $organizer->id = 77;
        $organizer->setRelation('roles', new EloquentCollection());

        $this->actingAs($organizer)->postJson('/player/push-subscriptions', [])->assertForbidden();
        $this->actingAs($organizer)->deleteJson('/player/push-subscriptions', [])->assertForbidden();
        $this->actingAs($organizer)->postJson('/player/push-subscriptions/test')->assertForbidden();
    }

    public function test_player_can_subscribe_and_unsubscribe_web_push_device(): void
    {
        $user = new User(['name' => 'Aarav', 'email' => 'aarav@tournax.test']);
        $user->id = 42;
        $user->setRelation('roles', new EloquentCollection());

        $stored = new PushSubscription([
            'user_id'          => 42,
            'endpoint_hash'    => hash('sha256', 'https://fcm.googleapis.com/fcm/send/device-1'),
            'endpoint'         => 'https://fcm.googleapis.com/fcm/send/device-1',
            'public_key'       => 'test-p256dh-key',
            'auth_token'       => 'test-auth-token',
            'content_encoding' => 'aes128gcm',
        ]);
        $stored->id = 15;

        $repo = Mockery::mock(PushSubscriptionRepositoryInterface::class);
        $repo->shouldReceive('upsertForUser')
            ->once()
            ->with(42, Mockery::on(function (StorePushSubscriptionDTO $dto): bool {
                return $dto->endpoint === 'https://fcm.googleapis.com/fcm/send/device-1'
                    && $dto->publicKey === 'test-p256dh-key'
                    && $dto->authToken === 'test-auth-token'
                    && $dto->contentEncoding === 'aes128gcm';
            }))
            ->andReturn($stored);

        $repo->shouldReceive('deleteByEndpointForUser')
            ->once()
            ->with(42, 'https://fcm.googleapis.com/fcm/send/device-1')
            ->andReturn(1);

        $this->app->instance(PushSubscriptionRepositoryInterface::class, $repo);

        $this->actingAs($user)
            ->withoutMiddleware(RoleMiddleware::class)
            ->postJson('/player/push-subscriptions', [
                'endpoint'         => 'https://fcm.googleapis.com/fcm/send/device-1',
                'public_key'       => 'test-p256dh-key',
                'auth_token'       => 'test-auth-token',
                'content_encoding' => 'aes128gcm',
            ])
            ->assertCreated()
            ->assertJson([
                'subscribed'     => true,
                'subscriptionId' => 15,
            ]);

        $this->actingAs($user)
            ->withoutMiddleware(RoleMiddleware::class)
            ->deleteJson('/player/push-subscriptions', [
                'endpoint' => 'https://fcm.googleapis.com/fcm/send/device-1',
            ])
            ->assertOk()
            ->assertJson([
                'removed' => true,
            ]);
    }

    public function test_web_push_service_sends_payload_touches_used_and_prunes_expired_endpoints(): void
    {
        config([
            'webpush.vapid.subject'     => 'https://tournax.test',
            'webpush.vapid.public_key'  => 'BPublicVapidKeyForTests',
            'webpush.vapid.private_key' => 'PrivateVapidKeyForTests',
        ]);

        $activeSub = new PushSubscription([
            'user_id'          => 42,
            'endpoint'         => 'https://fcm.googleapis.com/fcm/send/active',
            'public_key'       => base64_encode(str_repeat('A', 65)),
            'auth_token'       => base64_encode(str_repeat('B', 16)),
            'content_encoding' => 'aes128gcm',
        ]);

        $expiredSub = new PushSubscription([
            'user_id'          => 42,
            'endpoint'         => 'https://fcm.googleapis.com/fcm/send/expired',
            'public_key'       => base64_encode(str_repeat('C', 65)),
            'auth_token'       => base64_encode(str_repeat('D', 16)),
            'content_encoding' => 'aes128gcm',
        ]);

        $subRepo = Mockery::mock(PushSubscriptionRepositoryInterface::class);
        $subRepo->shouldReceive('getForUser')
            ->once()
            ->with(42)
            ->andReturn(new EloquentCollection([$activeSub, $expiredSub]));
        $subRepo->shouldReceive('touchLastUsed')
            ->once()
            ->with(['https://fcm.googleapis.com/fcm/send/active']);
        $subRepo->shouldReceive('deleteByEndpoints')
            ->once()
            ->with(['https://fcm.googleapis.com/fcm/send/expired'])
            ->andReturn(1);

        $settingRepo = Mockery::mock(AppSettingRepositoryInterface::class);
        $settingRepo->shouldReceive('getValue')
            ->with(PushNotificationSettingsService::KEY_PUSHER_ENABLED, '1')
            ->andReturn('1');
        $settingRepo->shouldReceive('getValue')
            ->with(PushNotificationSettingsService::KEY_BROWSER_ALERTS_ENABLED, '1')
            ->andReturn('1');

        $okReport = Mockery::mock(MessageSentReport::class);
        $okReport->shouldReceive('getEndpoint')->andReturn('https://fcm.googleapis.com/fcm/send/active');
        $okReport->shouldReceive('isSuccess')->andReturn(true);

        $goneReport = Mockery::mock(MessageSentReport::class);
        $goneReport->shouldReceive('getEndpoint')->andReturn('https://fcm.googleapis.com/fcm/send/expired');
        $goneReport->shouldReceive('isSuccess')->andReturn(false);
        $goneReport->shouldReceive('isSubscriptionExpired')->andReturn(true);

        $mockClient = Mockery::mock(WebPush::class);
        $mockClient->shouldReceive('queueNotification')->twice();
        $mockClient->shouldReceive('flush')->once()->andReturn((function () use ($okReport, $goneReport) {
            yield $okReport;
            yield $goneReport;
        })());

        $service = new WebPushService(
            subscriptionRepository: $subRepo,
            pushSettingsService:    new PushNotificationSettingsService($settingRepo),
            clientFactory:          static fn (): WebPush => $mockClient,
        );

        $result = $service->sendToUser(42, [
            'id'        => 900,
            'title'     => 'Lobby Room Unlocked',
            'message'   => 'Room ID ready for Match 1.',
            'actionUrl' => '/player/matches?match=200',
        ]);

        $this->assertSame(['sent' => 1, 'expired' => 1, 'failed' => 0], $result);
    }

    public function test_notification_service_dispatches_web_push_job_and_respects_admin_mute(): void
    {
        config([
            'webpush.vapid.public_key'  => 'BPublicVapidKeyForTests',
            'webpush.vapid.private_key' => 'PrivateVapidKeyForTests',
            'webpush.queue_enabled'     => true,
            'broadcasting.default'      => 'null',
        ]);

        Bus::fake([SendWebPushNotificationJob::class]);
        Event::fake();

        $settingRepo = Mockery::mock(AppSettingRepositoryInterface::class);
        $settingRepo->shouldReceive('getValue')
            ->with(PushNotificationSettingsService::KEY_PUSHER_ENABLED, '1')
            ->andReturn('1');
        $settingRepo->shouldReceive('getValue')
            ->with(PushNotificationSettingsService::KEY_BROWSER_ALERTS_ENABLED, '1')
            ->andReturn('1');

        $pushSettings = new PushNotificationSettingsService($settingRepo);
        $webPushService = new WebPushService(
            Mockery::mock(PushSubscriptionRepositoryInterface::class),
            $pushSettings,
        );

        $record = new Notification([
            'user_id'    => 55,
            'title'      => 'Match Results Posted',
            'message'    => 'View your scorecard.',
            'type'       => NotificationType::ResultUploaded,
            'action_url' => '/player/matches?match=301&status=completed',
        ]);
        $record->id = 404;
        $record->created_at = Carbon::now();

        $notifRepo = Mockery::mock(NotificationRepositoryInterface::class);
        $notifRepo->shouldReceive('create')->once()->andReturn($record);

        $notifService = new PlayerNotificationService($notifRepo, $pushSettings, $webPushService);

        $notifService->dispatchToUsers(
            userIds: [55],
            type: NotificationType::ResultUploaded,
            title: 'Match Results Posted',
            message: 'View your scorecard.',
            actionUrl: '/player/matches?match=301&status=completed',
        );

        Bus::assertDispatched(SendWebPushNotificationJob::class, function (SendWebPushNotificationJob $job): bool {
            return $job->userId === 55
                && ($job->payload['id'] ?? null) === 404
                && ($job->payload['actionUrl'] ?? null) === '/player/matches?match=301&status=completed';
        });

        // When Browser Desktop Alert Popups is disabled in Admin, Web Push stops
        $mutedSettingRepo = Mockery::mock(AppSettingRepositoryInterface::class);
        $mutedSettingRepo->shouldReceive('getValue')
            ->with(PushNotificationSettingsService::KEY_PUSHER_ENABLED, '1')
            ->andReturn('1');
        $mutedSettingRepo->shouldReceive('getValue')
            ->with(PushNotificationSettingsService::KEY_BROWSER_ALERTS_ENABLED, '1')
            ->andReturn('0');

        $mutedWebPush = new WebPushService(
            Mockery::mock(PushSubscriptionRepositoryInterface::class),
            new PushNotificationSettingsService($mutedSettingRepo),
        );

        $this->assertFalse($mutedWebPush->shouldDeliverWebPush());
    }

    public function test_notifications_page_shares_vapid_public_key_and_webpush_enabled_flag(): void
    {
        config([
            'webpush.vapid.public_key'  => 'BTestVapidPublicKeyXYZ',
            'webpush.vapid.private_key' => 'TestVapidPrivateKeyXYZ',
        ]);

        $user = new User(['name' => 'Aarav', 'email' => 'aarav@tournax.test']);
        $user->id = 42;
        $user->setRelation('roles', new EloquentCollection());

        $notifRepo = Mockery::mock(NotificationRepositoryInterface::class);
        $notifRepo->shouldReceive('countUnreadForUser')->with(42)->andReturn(0);
        $notifRepo->shouldReceive('getForUser')->with(42, 10)->andReturn(new EloquentCollection());
        $this->app->instance(NotificationRepositoryInterface::class, $notifRepo);

        $settingRepo = Mockery::mock(AppSettingRepositoryInterface::class);
        $settingRepo->shouldReceive('getValue')->andReturn('1');
        $this->app->instance(AppSettingRepositoryInterface::class, $settingRepo);

        $this->actingAs($user)
            ->withoutMiddleware(RoleMiddleware::class)
            ->get('/player/notifications')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Player/Notifications')
                ->where('pusher.webpush_enabled', true)
                ->where('pusher.vapid_public_key', 'BTestVapidPublicKeyXYZ')
            );
    }

    public function test_container_resolves_notification_and_registration_services_with_web_push_wired(): void
    {
        $notificationService = $this->app->make(PlayerNotificationService::class);
        $notifReflect = new \ReflectionObject($notificationService);

        $this->assertInstanceOf(
            WebPushService::class,
            $notifReflect->getProperty('webPushService')->getValue($notificationService),
        );
        $this->assertInstanceOf(
            PushNotificationSettingsService::class,
            $notifReflect->getProperty('pushSettingsService')->getValue($notificationService),
        );

        $registrationService = $this->app->make(TournamentRegistrationService::class);
        $regReflect = new \ReflectionObject($registrationService);

        $this->assertInstanceOf(
            PlayerNotificationService::class,
            $regReflect->getProperty('playerNotificationService')->getValue($registrationService),
        );

        $keys = \Minishlink\WebPush\VAPID::createVapidKeys();
        config([
            'webpush.vapid.subject'     => 'https://tournax.test',
            'webpush.vapid.public_key'  => $keys['publicKey'],
            'webpush.vapid.private_key' => $keys['privateKey'],
        ]);

        $webPushService = $this->app->make(WebPushService::class);
        $resolveClient = (new \ReflectionObject($webPushService))->getMethod('resolveClient');
        $resolveClient->setAccessible(true);

        $this->assertInstanceOf(WebPush::class, $resolveClient->invoke($webPushService));
    }
}

