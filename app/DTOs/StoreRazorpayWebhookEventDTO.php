<?php

declare(strict_types=1);

namespace App\DTOs;

use App\Enums\WebhookEventStatus;

readonly class StoreRazorpayWebhookEventDTO
{
    /**
     * @param  array<string, mixed>  $payload
     */
    public function __construct(
        public ?string $eventId,
        public string $event,
        public ?string $entityId,
        public ?string $razorpayPaymentId,
        public ?string $razorpaySubscriptionId,
        public ?string $signature,
        public bool $signatureValid,
        public array $payload,
        public WebhookEventStatus $status = WebhookEventStatus::Received,
        public ?string $errorMessage = null,
    ) {}
}

