<?php

declare(strict_types=1);

namespace App\Services;

use App\DTOs\StoreRazorpayWebhookEventDTO;
use App\Enums\WebhookEventStatus;
use App\Models\RazorpayWebhookEvent;
use App\Repositories\Contracts\OrganizerSubscriptionRepositoryInterface;
use App\Repositories\Contracts\RazorpayWebhookEventRepositoryInterface;
use Illuminate\Support\Facades\Log;
use Throwable;

class RazorpayWebhookService
{
    public function __construct(
        private readonly RazorpayService $razorpay,
        private readonly OrganizerSubscriptionService $subscriptionService,
        private readonly OrganizerSubscriptionRepositoryInterface $subscriptionRepository,
        private readonly RazorpayWebhookEventRepositoryInterface $webhookEventRepository,
    ) {}

    /**
     * @return array{status: int, body: string}
     */
    public function process(string $rawBody, string $signature, ?string $eventIdHeader): array
    {
        $payload = json_decode($rawBody, true);
        if (! is_array($payload)) {
            $payload = ['raw' => $rawBody];
        }

        $event    = (string) ($payload['event'] ?? '');
        $eventId  = $this->resolveEventId($eventIdHeader, $rawBody);
        $secret   = (string) config('services.razorpay.webhook_secret');
        $isValid  = $secret === '' || $this->razorpay->verifyWebhookSignature($rawBody, $signature, $secret);

        if (! $isValid) {
            $this->recordEvent(null, $event, $payload, $signature, false, WebhookEventStatus::Failed, 'Signature mismatch');
            Log::warning('Razorpay webhook signature mismatch', ['event' => $event, 'event_id' => $eventId]);

            return ['status' => 401, 'body' => 'Unauthorized'];
        }

        if ($eventId !== null && $this->webhookEventRepository->findByEventId($eventId) !== null) {
            Log::info('Razorpay webhook duplicate skipped', ['event' => $event, 'event_id' => $eventId]);

            return ['status' => 200, 'body' => 'OK'];
        }

        $record = $this->recordEvent($eventId, $event, $payload, $signature, true, WebhookEventStatus::Received);

        Log::info('Razorpay webhook received', ['event' => $event, 'event_id' => $eventId, 'record_id' => $record->id]);

        try {
            $handled = match ($event) {
                'subscription.charged'   => $this->handleCharged($payload),
                'subscription.cancelled' => $this->handleCancelled($payload),
                default                  => false,
            };

            $this->webhookEventRepository->updateStatus(
                $record,
                $handled ? WebhookEventStatus::Processed : WebhookEventStatus::Ignored,
            );
        } catch (Throwable $e) {
            $this->webhookEventRepository->updateStatus($record, WebhookEventStatus::Failed, $e->getMessage());
            Log::error('Razorpay webhook processing failed', [
                'record_id' => $record->id,
                'event'     => $event,
                'error'     => $e->getMessage(),
            ]);

            return ['status' => 500, 'body' => 'Webhook processing error'];
        }

        return ['status' => 200, 'body' => 'OK'];
    }

    /**
     * @param  array<string, mixed>  $payload
     */
    private function handleCharged(array $payload): bool
    {
        $rzpSubId  = $this->extractString($payload, ['payload', 'subscription', 'entity', 'id']);
        $paymentId = $this->extractString($payload, ['payload', 'payment', 'entity', 'id']);

        if ($rzpSubId === null) {
            return false;
        }

        $subscription = $this->subscriptionRepository->findLatestByRazorpaySubscriptionId($rzpSubId);

        if ($subscription === null) {
            Log::warning('Webhook: subscription not found', ['rzp_sub_id' => $rzpSubId]);

            return false;
        }

        $base   = $subscription->end_date ? $subscription->end_date->copy() : now();
        $newEnd = $base->addMonth();

        $this->subscriptionRepository->renewFromWebhook($subscription, $newEnd->toDateString(), $paymentId);

        Log::info('Subscription renewed via webhook', [
            'subscription_id' => $subscription->id,
            'new_end_date'    => $newEnd->toDateString(),
        ]);

        return true;
    }

    /**
     * @param  array<string, mixed>  $payload
     */
    private function handleCancelled(array $payload): bool
    {
        $rzpSubId = $this->extractString($payload, ['payload', 'subscription', 'entity', 'id']);

        if ($rzpSubId === null) {
            return false;
        }

        $subscription = $this->subscriptionRepository->findActiveByRazorpaySubscriptionId($rzpSubId);

        if ($subscription === null) {
            return false;
        }

        $this->subscriptionRepository->markCancelled($subscription);
        $this->subscriptionService->assignFreePlan($subscription->user_id);

        Log::info('Subscription cancelled via webhook', ['subscription_id' => $subscription->id]);

        return true;
    }

    /**
     * @param  array<string, mixed>  $payload
     */
    private function recordEvent(
        ?string $eventId,
        string $event,
        array $payload,
        string $signature,
        bool $signatureValid,
        WebhookEventStatus $status,
        ?string $errorMessage = null,
    ): RazorpayWebhookEvent {
        $subscriptionId = $this->extractString($payload, ['payload', 'subscription', 'entity', 'id']);
        $paymentId      = $this->extractString($payload, ['payload', 'payment', 'entity', 'id']);
        $orderId        = $this->extractString($payload, ['payload', 'order', 'entity', 'id']);

        return $this->webhookEventRepository->store(new StoreRazorpayWebhookEventDTO(
            eventId: $eventId,
            event: $event !== '' ? $event : 'unknown',
            entityId: $subscriptionId ?? $paymentId ?? $orderId,
            razorpayPaymentId: $paymentId,
            razorpaySubscriptionId: $subscriptionId,
            signature: $signature !== '' ? $signature : null,
            signatureValid: $signatureValid,
            payload: $payload,
            status: $status,
            errorMessage: $errorMessage,
        ));
    }

    private function resolveEventId(?string $headerValue, string $rawBody): ?string
    {
        $trimmed = trim((string) $headerValue);
        if ($trimmed !== '') {
            return $trimmed;
        }

        return $rawBody !== '' ? 'sha256:' . hash('sha256', $rawBody) : null;
    }

    /**
     * @param  array<string, mixed>  $data
     * @param  array<int, string>  $path
     */
    private function extractString(array $data, array $path): ?string
    {
        $current = $data;
        foreach ($path as $segment) {
            if (! is_array($current) || ! array_key_exists($segment, $current)) {
                return null;
            }
            $current = $current[$segment];
        }

        return is_string($current) && $current !== '' ? $current : null;
    }
}
