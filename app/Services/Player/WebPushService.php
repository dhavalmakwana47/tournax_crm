<?php

declare(strict_types=1);

namespace App\Services\Player;

use App\DTOs\Player\StorePushSubscriptionDTO;
use App\Jobs\SendWebPushNotificationJob;
use App\Models\PushSubscription;
use App\Repositories\Contracts\PushSubscriptionRepositoryInterface;
use App\Services\Admin\PushNotificationSettingsService;
use Closure;
use Illuminate\Support\Facades\Log;
use Minishlink\WebPush\Subscription;
use Minishlink\WebPush\WebPush;
use Psr\Log\NullLogger;
use Throwable;

class WebPushService
{
    public function __construct(
        private readonly PushSubscriptionRepositoryInterface $subscriptionRepository,
        private readonly ?PushNotificationSettingsService $pushSettingsService = null,
        private readonly ?Closure $clientFactory = null,
    ) {}

    public function isConfigured(): bool
    {
        return ! empty(config('webpush.vapid.public_key'))
            && ! empty(config('webpush.vapid.private_key'));
    }

    public function getPublicKey(): ?string
    {
        $key = config('webpush.vapid.public_key');

        return is_string($key) && $key !== '' ? $key : null;
    }

    public function shouldDeliverWebPush(): bool
    {
        if (! $this->isConfigured()) {
            return false;
        }

        if ($this->pushSettingsService === null) {
            return true;
        }

        return $this->pushSettingsService->isPusherNotificationsEnabled()
            && $this->pushSettingsService->isBrowserAlertsEnabled();
    }

    public function subscribe(int $userId, StorePushSubscriptionDTO $dto): PushSubscription
    {
        return $this->subscriptionRepository->upsertForUser($userId, $dto);
    }

    public function unsubscribe(int $userId, string $endpoint): int
    {
        return $this->subscriptionRepository->deleteByEndpointForUser($userId, $endpoint);
    }

    /**
     * @param  array<string, mixed>  $payload
     */
    public function dispatchToUser(int $userId, array $payload): void
    {
        if (! $this->shouldDeliverWebPush()) {
            return;
        }

        if ((bool) config('webpush.queue_enabled', false)) {
            SendWebPushNotificationJob::dispatch($userId, $payload);

            return;
        }

        SendWebPushNotificationJob::dispatchAfterResponse($userId, $payload);
    }

    /**
     * @param  array<string, mixed>  $payload
     * @return array{sent: int, expired: int, failed: int}
     */
    public function sendToUser(int $userId, array $payload): array
    {
        if (! $this->shouldDeliverWebPush()) {
            return ['sent' => 0, 'expired' => 0, 'failed' => 0];
        }

        $subscriptions = $this->subscriptionRepository->getForUser($userId);
        if ($subscriptions->isEmpty()) {
            return ['sent' => 0, 'expired' => 0, 'failed' => 0];
        }

        try {
            $client = $this->resolveClient();
            $encoded = json_encode($this->normalizePayload($payload), JSON_THROW_ON_ERROR);

            foreach ($subscriptions as $record) {
                $client->queueNotification(
                    Subscription::create([
                        'endpoint'        => $record->endpoint,
                        'publicKey'       => $record->public_key,
                        'authToken'       => $record->auth_token,
                        'contentEncoding' => $record->content_encoding ?: 'aes128gcm',
                    ]),
                    $encoded,
                );
            }

            return $this->collectDeliveryReports($client, $userId);
        } catch (Throwable $exception) {
            Log::warning('Web Push delivery failed', [
                'user_id' => $userId,
                'error'   => $exception->getMessage(),
            ]);

            return ['sent' => 0, 'expired' => 0, 'failed' => $subscriptions->count()];
        }
    }

    private function resolveClient(): WebPush
    {
        if ($this->clientFactory !== null) {
            return ($this->clientFactory)();
        }

        $client = new WebPush(
            auth: [
                'VAPID' => [
                    'subject'    => (string) config('webpush.vapid.subject', 'mailto:admin@tournax.local'),
                    'publicKey'  => (string) config('webpush.vapid.public_key'),
                    'privateKey' => (string) config('webpush.vapid.private_key'),
                ],
            ],
            defaultOptions: [
                'TTL'     => (int) config('webpush.ttl', 2419200),
                'urgency' => (string) config('webpush.urgency', 'high'),
            ],
            logger: new NullLogger(),
        );
        $client->setReuseVAPIDHeaders(true);

        return $client;
    }

    /**
     * @param  array<string, mixed>  $payload
     * @return array<string, mixed>
     */
    private function normalizePayload(array $payload): array
    {
        return [
            'id'        => $payload['id'] ?? null,
            'title'     => (string) ($payload['title'] ?? 'TournaX Update'),
            'message'   => (string) ($payload['message'] ?? ''),
            'actionUrl' => (string) ($payload['actionUrl'] ?? '/player/notifications'),
            'type'      => (string) ($payload['type'] ?? 'tournament_update'),
            'tag'       => isset($payload['id'])
                ? "tournax-notif-{$payload['id']}"
                : 'tournax-update',
        ];
    }

    /**
     * @return array{sent: int, expired: int, failed: int}
     */
    private function collectDeliveryReports(WebPush $client, int $userId): array
    {
        $sentEndpoints = [];
        $expiredEndpoints = [];
        $failedCount = 0;

        foreach ($this->flushSafely($client) as $report) {
            $endpoint = $report->getEndpoint();

            if ($report->isSuccess()) {
                $sentEndpoints[] = $endpoint;
                continue;
            }

            if ($report->isSubscriptionExpired()) {
                $expiredEndpoints[] = $endpoint;
                continue;
            }

            $failedCount++;
            Log::warning('Web Push endpoint rejected notification', [
                'user_id'  => $userId,
                'endpoint' => $endpoint,
                'reason'   => $report->getReason(),
            ]);
        }

        $this->subscriptionRepository->touchLastUsed($sentEndpoints);
        $this->subscriptionRepository->deleteByEndpoints($expiredEndpoints);

        return [
            'sent'    => count($sentEndpoints),
            'expired' => count($expiredEndpoints),
            'failed'  => $failedCount,
        ];
    }

    /**
     * Suppress third-party vendor deprecation notices from web-token during flush so Laravel does not abort delivery.
     *
     * @return iterable<int, \Minishlink\WebPush\MessageSentReport>
     */
    private function flushSafely(WebPush $client): iterable
    {
        $previous = set_error_handler(static function (int $severity, string $message, string $file, int $line) use (&$previous): bool {
            if ($severity === E_USER_DEPRECATED || $severity === E_USER_NOTICE) {
                return true;
            }

            return $previous !== null ? (bool) ($previous)($severity, $message, $file, $line) : false;
        });

        try {
            $reports = [];
            foreach ($client->flush() as $report) {
                $reports[] = $report;
            }

            return $reports;
        } finally {
            restore_error_handler();
        }
    }
}

