<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Enums\SubscriptionStatus;
use App\Models\UserSubscription;
use App\Services\OrganizerSubscriptionService;
use App\Services\RazorpayService;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Log;

class RazorpayWebhookController extends Controller
{
    public function __construct(
        private readonly RazorpayService $razorpay,
        private readonly OrganizerSubscriptionService $subscriptionService,
    ) {}

    public function handle(Request $request): Response
    {
        $signature = $request->header('X-Razorpay-Signature', '');
        $body      = $request->getContent();
        $secret    = (string) config('services.razorpay.webhook_secret');

        if ($secret !== '' && ! $this->razorpay->verifyWebhookSignature($body, $signature, $secret)) {
            Log::warning('Razorpay webhook signature mismatch');
            return response('Unauthorized', 401);
        }

        $payload = json_decode($body, true);
        $event   = $payload['event'] ?? '';

        Log::info('Razorpay webhook received', ['event' => $event]);

        match ($event) {
            'subscription.charged'   => $this->handleCharged($payload),
            'subscription.cancelled' => $this->handleCancelled($payload),
            default                  => null,
        };

        return response('OK', 200);
    }

    private function handleCharged(array $payload): void
    {
        $rzpSubId  = $payload['payload']['subscription']['entity']['id'] ?? null;
        $paymentId = $payload['payload']['payment']['entity']['id'] ?? null;

        if (! $rzpSubId) {
            return;
        }

        $subscription = UserSubscription::where('razorpay_subscription_id', $rzpSubId)->latest()->first();

        if (! $subscription) {
            Log::warning('Webhook: subscription not found', ['rzp_sub_id' => $rzpSubId]);
            return;
        }

        // Extend end_date by 1 billing cycle from current end_date (or today)
        $base    = $subscription->end_date ?? now();
        $newEnd  = $base->addMonth();

        $subscription->update([
            'status'              => SubscriptionStatus::Active->value,
            'end_date'            => $newEnd->toDateString(),
            'razorpay_payment_id' => $paymentId,
        ]);

        Log::info('Subscription renewed via webhook', [
            'subscription_id' => $subscription->id,
            'new_end_date'    => $newEnd->toDateString(),
        ]);
    }

    private function handleCancelled(array $payload): void
    {
        $rzpSubId = $payload['payload']['subscription']['entity']['id'] ?? null;

        if (! $rzpSubId) {
            return;
        }

        $subscription = UserSubscription::where('razorpay_subscription_id', $rzpSubId)
            ->where('status', SubscriptionStatus::Active->value)
            ->first();

        if (! $subscription) {
            return;
        }

        $subscription->update(['status' => SubscriptionStatus::Cancelled->value]);

        $this->subscriptionService->assignFreePlan($subscription->user_id);

        Log::info('Subscription cancelled via webhook', ['subscription_id' => $subscription->id]);
    }
}
