<?php

declare(strict_types=1);

namespace App\Services\Admin;

use App\DTOs\Admin\UpdatePushNotificationSettingsDTO;
use App\Repositories\Contracts\AppSettingRepositoryInterface;

final readonly class PushNotificationSettingsService
{
    public const KEY_PUSHER_ENABLED = 'pusher_notifications_enabled';

    public const KEY_BROWSER_ALERTS_ENABLED = 'browser_push_alerts_enabled';

    public function __construct(
        private AppSettingRepositoryInterface $settingRepository,
    ) {}

    public function isPusherConfigured(): bool
    {
        return config('broadcasting.default') === 'pusher'
            && ! empty(config('broadcasting.connections.pusher.key'))
            && ! empty(config('broadcasting.connections.pusher.secret'))
            && ! empty(config('broadcasting.connections.pusher.app_id'));
    }

    public function isPusherClientKeySet(): bool
    {
        return config('broadcasting.default') === 'pusher'
            && ! empty(config('broadcasting.connections.pusher.key'));
    }

    public function isPusherNotificationsEnabled(): bool
    {
        $raw = $this->settingRepository->getValue(self::KEY_PUSHER_ENABLED, '1');

        return filter_var($raw, FILTER_VALIDATE_BOOLEAN);
    }

    public function isBrowserAlertsEnabled(): bool
    {
        $raw = $this->settingRepository->getValue(self::KEY_BROWSER_ALERTS_ENABLED, '1');

        return filter_var($raw, FILTER_VALIDATE_BOOLEAN);
    }

    public function shouldBroadcastPusherNotifications(): bool
    {
        return $this->isPusherClientKeySet() && $this->isPusherNotificationsEnabled();
    }

    /**
     * @return array<string, mixed>
     */
    public function getOverview(): array
    {
        return [
            'pusherNotificationsEnabled' => $this->isPusherNotificationsEnabled(),
            'browserAlertsEnabled'       => $this->isBrowserAlertsEnabled(),
            'pusherConfigured'           => $this->isPusherConfigured(),
            'webPushConfigured'          => ! empty(config('webpush.vapid.public_key')) && ! empty(config('webpush.vapid.private_key')),
            'broadcastDriver'            => (string) config('broadcasting.default'),
            'pusherCluster'              => (string) config('broadcasting.connections.pusher.options.cluster', 'ap2'),
            'hasPusherKey'               => ! empty(config('broadcasting.connections.pusher.key')),
            'hasPusherSecret'            => ! empty(config('broadcasting.connections.pusher.secret')),
            'hasPusherAppId'             => ! empty(config('broadcasting.connections.pusher.app_id')),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public function update(UpdatePushNotificationSettingsDTO $dto, int $adminId): array
    {
        $this->settingRepository->setValue(
            self::KEY_PUSHER_ENABLED,
            $dto->pusherNotificationsEnabled ? '1' : '0',
            $adminId,
        );

        $this->settingRepository->setValue(
            self::KEY_BROWSER_ALERTS_ENABLED,
            $dto->browserAlertsEnabled ? '1' : '0',
            $adminId,
        );

        return $this->getOverview();
    }
}

