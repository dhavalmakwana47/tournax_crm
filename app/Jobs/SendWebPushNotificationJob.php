<?php

declare(strict_types=1);

namespace App\Jobs;

use App\Services\Player\WebPushService;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;

class SendWebPushNotificationJob implements ShouldQueue
{
    use Queueable;

    public int $tries = 2;

    public int $backoff = 10;

    /**
     * @param  array<string, mixed>  $payload
     */
    public function __construct(
        public readonly int $userId,
        public readonly array $payload,
    ) {}

    public function handle(WebPushService $webPushService): void
    {
        $webPushService->sendToUser($this->userId, $this->payload);
    }
}

