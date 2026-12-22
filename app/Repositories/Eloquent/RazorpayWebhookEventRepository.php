<?php

declare(strict_types=1);

namespace App\Repositories\Eloquent;

use App\DTOs\StoreRazorpayWebhookEventDTO;
use App\Enums\WebhookEventStatus;
use App\Models\RazorpayWebhookEvent;
use App\Repositories\Contracts\RazorpayWebhookEventRepositoryInterface;

class RazorpayWebhookEventRepository implements RazorpayWebhookEventRepositoryInterface
{
    public function findByEventId(string $eventId): ?RazorpayWebhookEvent
    {
        return RazorpayWebhookEvent::where('event_id', $eventId)->first();
    }

    public function store(StoreRazorpayWebhookEventDTO $dto): RazorpayWebhookEvent
    {
        return RazorpayWebhookEvent::create([
            'event_id'                 => $dto->eventId,
            'event'                    => $dto->event,
            'entity_id'                => $dto->entityId,
            'razorpay_payment_id'      => $dto->razorpayPaymentId,
            'razorpay_subscription_id' => $dto->razorpaySubscriptionId,
            'signature'                => $dto->signature,
            'signature_valid'          => $dto->signatureValid,
            'status'                   => $dto->status->value,
            'payload'                  => $dto->payload,
            'error_message'            => $dto->errorMessage,
        ]);
    }

    public function updateStatus(
        RazorpayWebhookEvent $webhookEvent,
        WebhookEventStatus $status,
        ?string $errorMessage = null,
    ): RazorpayWebhookEvent {
        $webhookEvent->update([
            'status'        => $status->value,
            'error_message' => $errorMessage,
            'processed_at'  => in_array($status, [WebhookEventStatus::Processed, WebhookEventStatus::Ignored], true)
                ? now()
                : $webhookEvent->processed_at,
        ]);

        return $webhookEvent->refresh();
    }
}

