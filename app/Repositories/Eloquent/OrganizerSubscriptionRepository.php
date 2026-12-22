<?php

declare(strict_types=1);

namespace App\Repositories\Eloquent;

use App\Enums\PaymentProvider;
use App\Enums\PaymentType;
use App\Enums\SubscriptionStatus;
use App\Models\SubscriptionPlan;
use App\Models\UserSubscription;
use App\Repositories\Contracts\OrganizerSubscriptionRepositoryInterface;
use Illuminate\Database\Eloquent\Collection;

class OrganizerSubscriptionRepository implements OrganizerSubscriptionRepositoryInterface
{
    public function findFreePlan(): ?SubscriptionPlan
    {
        return SubscriptionPlan::where('slug', config('plans.default_slug', 'free-starter'))
            ->where('is_active', true)
            ->with('features')
            ->first();
    }

    public function findPlanById(int $id): ?SubscriptionPlan
    {
        return SubscriptionPlan::where('is_active', true)->with('features')->find($id);
    }

    public function findActivePaidSubscription(int $userId): ?UserSubscription
    {
        $today = now()->toDateString();

        return UserSubscription::where('user_id', $userId)
            ->where('status', SubscriptionStatus::Active->value)
            ->where('payment_provider', '!=', PaymentProvider::Free->value)
            ->where(function ($query) use ($today): void {
                $query->whereNull('end_date')
                    ->orWhereDate('end_date', '>=', $today);
            })
            ->with('plan')
            ->latest('id')
            ->first();
    }

    public function createFreeSubscription(int $userId, int $planId): UserSubscription
    {
        $existing = UserSubscription::where('user_id', $userId)
            ->where('status', SubscriptionStatus::Active->value)
            ->latest('id')
            ->first();

        if ($existing !== null) {
            return $existing;
        }

        return UserSubscription::create([
            'user_id'          => $userId,
            'plan_id'          => $planId,
            'status'           => SubscriptionStatus::Active->value,
            'start_date'       => now()->toDateString(),
            'end_date'         => null,
            'auto_renew'       => false,
            'payment_provider' => PaymentProvider::Free->value,
            'payment_type'     => PaymentType::Free->value,
        ]);
    }

    public function createPendingSubscription(
        int         $userId,
        int         $planId,
        PaymentType $paymentType,
        ?string     $razorpayOrderId        = null,
        ?string     $razorpaySubscriptionId = null,
    ): UserSubscription {
        return UserSubscription::create([
            'user_id'                  => $userId,
            'plan_id'                  => $planId,
            'status'                   => SubscriptionStatus::Pending->value,
            'start_date'               => now()->toDateString(),
            'end_date'                 => now()->addMonth()->toDateString(), // tentative, overwritten on activate
            'auto_renew'               => $paymentType === PaymentType::Subscription,
            'payment_provider'         => PaymentProvider::Razorpay->value,
            'payment_type'             => $paymentType->value,
            'razorpay_order_id'        => $razorpayOrderId,
            'razorpay_subscription_id' => $razorpaySubscriptionId,
        ]);
    }

    public function activateSubscription(UserSubscription $subscription, string $razorpayPaymentId): UserSubscription
    {
        // Cancel all other active subscriptions for this user
        UserSubscription::where('user_id', $subscription->user_id)
            ->where('id', '!=', $subscription->id)
            ->where('status', SubscriptionStatus::Active->value)
            ->update(['status' => SubscriptionStatus::Cancelled->value]);

        $startDate = now();

        // end_date: +30 days for one_time, +1 month for subscription (Razorpay handles renewal)
        $endDate = match ($subscription->payment_type) {
            PaymentType::OneTime      => $startDate->copy()->addDays(30),
            PaymentType::Subscription => $startDate->copy()->addMonth(),
            default                   => null,
        };

        $subscription->update([
            'status'              => SubscriptionStatus::Active->value,
            'start_date'          => $startDate->toDateString(),
            'end_date'            => $endDate?->toDateString(),
            'razorpay_payment_id' => $razorpayPaymentId,
        ]);

        return $subscription->fresh('plan');
    }

    public function findLatestByRazorpaySubscriptionId(string $razorpaySubscriptionId): ?UserSubscription
    {
        return UserSubscription::where('razorpay_subscription_id', $razorpaySubscriptionId)
            ->latest('id')
            ->first();
    }

    public function findActiveByRazorpaySubscriptionId(string $razorpaySubscriptionId): ?UserSubscription
    {
        return UserSubscription::where('razorpay_subscription_id', $razorpaySubscriptionId)
            ->where('status', SubscriptionStatus::Active->value)
            ->first();
    }

    public function renewFromWebhook(UserSubscription $subscription, string $newEndDate, ?string $razorpayPaymentId): UserSubscription
    {
        $subscription->update([
            'status'              => SubscriptionStatus::Active->value,
            'end_date'            => $newEndDate,
            'razorpay_payment_id' => $razorpayPaymentId,
        ]);

        return $subscription->refresh();
    }

    public function markCancelled(UserSubscription $subscription): UserSubscription
    {
        $subscription->update(['status' => SubscriptionStatus::Cancelled->value]);

        return $subscription->refresh();
    }

    public function allActivePlans(): Collection
    {
        return SubscriptionPlan::where('is_active', true)
            ->where('is_custom', false)
            ->with('features')
            ->orderBy('price')
            ->get();
    }
}
