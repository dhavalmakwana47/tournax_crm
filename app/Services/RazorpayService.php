<?php

declare(strict_types=1);

namespace App\Services;

use App\Exceptions\SubscriptionPlanException;
use App\Services\Contracts\RazorpayGatewayInterface;
use Illuminate\Support\Facades\Log;
use Razorpay\Api\Api;
use Razorpay\Api\Errors\SignatureVerificationError;

final class RazorpayService implements RazorpayGatewayInterface
{
    private Api $api;

    public function __construct()
    {
        $keyId     = (string) config('services.razorpay.key_id');
        $keySecret = (string) config('services.razorpay.key_secret');

        if ($keyId === '' || $keySecret === '') {
            throw SubscriptionPlanException::razorpayError(
                'Razorpay is not configured. Set RAZORPAY_KEY_ID and RAZORPAY_KEY_SECRET in .env.'
            );
        }

        $this->api = new Api($keyId, $keySecret);
    }

    /**
     * Create a one-time Razorpay Order.
     */
    public function createOrder(float $amountInRupees, string $currency = 'INR', string $receipt = ''): array
    {
        try {
            $order = $this->api->order->create([
                'amount'   => (int) round($amountInRupees * 100),
                'currency' => $currency,
                'receipt'  => $receipt ?: 'rcpt_' . uniqid(),
            ]);

            Log::info('Razorpay order created', ['order_id' => $order->id]);

            return $order->toArray();
        } catch (\Exception $e) {
            Log::error('Razorpay createOrder failed', ['error' => $e->getMessage()]);
            throw SubscriptionPlanException::razorpayError('Failed to create payment order: ' . $e->getMessage());
        }
    }

    /**
     * Verify one-time order payment signature.
     */
    public function verifyOrderSignature(string $orderId, string $paymentId, string $signature): bool
    {
        try {
            $this->api->utility->verifyPaymentSignature([
                'razorpay_order_id'   => $orderId,
                'razorpay_payment_id' => $paymentId,
                'razorpay_signature'  => $signature,
            ]);

            return true;
        } catch (SignatureVerificationError $e) {
            Log::warning('Razorpay order signature verification failed', [
                'order_id'   => $orderId,
                'payment_id' => $paymentId,
                'error'      => $e->getMessage(),
            ]);

            return false;
        }
    }

    /**
     * Create or fetch a Razorpay Plan for a given billing cycle + amount.
     * Returns the Razorpay plan_id (e.g. "plan_XXXXXXXX").
     */
    public function ensureRazorpayPlan(string $name, float $amountInRupees, string $currency, string $period, int $interval = 1): string
    {
        try {
            $plan = $this->api->plan->create([
                'period'   => $period,   // 'monthly' | 'yearly' | 'weekly' | 'daily'
                'interval' => $interval,
                'item'     => [
                    'name'     => $name,
                    'amount'   => (int) round($amountInRupees * 100),
                    'currency' => $currency,
                ],
            ]);

            Log::info('Razorpay plan created', ['plan_id' => $plan->id]);

            return $plan->id;
        } catch (\Exception $e) {
            Log::error('Razorpay ensureRazorpayPlan failed', ['error' => $e->getMessage()]);
            throw SubscriptionPlanException::razorpayError('Failed to create Razorpay plan: ' . $e->getMessage());
        }
    }

    /**
     * Create a Razorpay Subscription for a given Razorpay plan_id.
     * total_count = how many billing cycles (e.g. 12 for 1 year of monthly).
     */
    public function createSubscription(string $razorpayPlanId, int $totalCount = 120): array
    {
        try {
            $subscription = $this->api->subscription->create([
                'plan_id'     => $razorpayPlanId,
                'total_count' => $totalCount,
                'quantity'    => 1,
            ]);

            Log::info('Razorpay subscription created', ['subscription_id' => $subscription->id]);

            return $subscription->toArray();
        } catch (\Exception $e) {
            Log::error('Razorpay createSubscription failed', ['error' => $e->getMessage()]);
            throw SubscriptionPlanException::razorpayError('Failed to create subscription: ' . $e->getMessage());
        }
    }

    /**
     * Cancel a Razorpay Subscription immediately.
     */
    public function cancelSubscription(string $razorpaySubscriptionId): void
    {
        try {
            $this->api->subscription->fetch($razorpaySubscriptionId)->cancel(['cancel_at_cycle_end' => 0]);
            Log::info('Razorpay subscription cancelled', ['subscription_id' => $razorpaySubscriptionId]);
        } catch (\Exception $e) {
            Log::warning('Razorpay cancelSubscription failed', ['subscription_id' => $razorpaySubscriptionId, 'error' => $e->getMessage()]);
        }
    }

    /**
     * Verify Razorpay subscription payment signature.
     */
    public function verifySubscriptionSignature(string $subscriptionId, string $paymentId, string $signature): bool
    {
        try {
            $this->api->utility->verifyPaymentSignature([
                'razorpay_subscription_id' => $subscriptionId,
                'razorpay_payment_id'      => $paymentId,
                'razorpay_signature'       => $signature,
            ]);

            return true;
        } catch (SignatureVerificationError $e) {
            Log::warning('Razorpay subscription signature verification failed', [
                'subscription_id' => $subscriptionId,
                'payment_id'      => $paymentId,
                'error'           => $e->getMessage(),
            ]);

            return false;
        }
    }

    /**
     * Verify webhook signature.
     */
    public function verifyWebhookSignature(string $body, string $signature, string $secret): bool
    {
        try {
            $this->api->utility->verifyWebhookSignature($body, $signature, $secret);
            return true;
        } catch (SignatureVerificationError) {
            return false;
        }
    }
}
