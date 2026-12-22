<?php

declare(strict_types=1);

namespace App\Repositories\Contracts;

use App\DTOs\StoreRazorpayWebhookEventDTO;
use App\Enums\WebhookEventStatus;
use App\Models\RazorpayWebhookEvent;

interface RazorpayWebhookEventRepositoryInterface
{
    public function findByEventId(string $eventId): ?RazorpayWebhookEvent;

    public function store(StoreRazorpayWebhookEventDTO $dto): RazorpayWebhookEvent;

    public function updateStatus(
        RazorpayWebhookEvent $webhookEvent,
        WebhookEventStatus $status,
        ?string $errorMessage = null,
    ): RazorpayWebhookEvent;
}

