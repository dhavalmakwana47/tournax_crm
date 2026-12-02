<?php

declare(strict_types=1);

namespace App\DTOs\Admin;

final readonly class UpdatePushNotificationSettingsDTO
{
    public function __construct(
        public bool $pusherNotificationsEnabled,
        public bool $browserAlertsEnabled,
    ) {}

    /**
     * @param  array<string, mixed>  $validated
     */
    public static function fromArray(array $validated): self
    {
        return new self(
            pusherNotificationsEnabled: (bool) ($validated['pusher_notifications_enabled'] ?? false),
            browserAlertsEnabled:       (bool) ($validated['browser_push_alerts_enabled'] ?? false),
        );
    }
}

