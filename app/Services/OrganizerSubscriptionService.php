<?php

declare(strict_types=1);

namespace App\Services;

use App\DTOs\InitiateSubscriptionDTO;
use App\DTOs\VerifyPaymentDTO;
use App\Enums\PaymentType;
use App\Enums\SubscriptionStatus;
use App\Exceptions\SubscriptionPlanException;
use App\Models\SubscriptionPlan;
use App\Models\UserSubscription;
use App\Repositories\Contracts\OrganizerSubscriptionRepositoryInterface;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

final readonly class OrganizerSubscriptionService
{
    public function __construct(
        private OrganizerSubscriptionRepositoryInterface $repository,
        private RazorpayService $razorpay,
    ) {}

    /** @return Collection<int, SubscriptionPlan> */
    public function listPlans(): Collection
    {
        return $this->repository->allActivePlans();
    }

    public function assignFreePlan(int $userId): UserSubscription
    {
        $plan = $this->repository->findFreePlan();

        if ($plan === null) {
            throw SubscriptionPlanException::freePlanNotFound();
        }

        return $this->repository->createFreeSubscription($userId, $plan->id);
    }

    public function initiatePayment(int $userId, InitiateSubscriptionDTO $dto): array
    {
        $plan = $this->repository->findPlanById($dto->planId);

        if ($plan === null) {
            throw SubscriptionPlanException::planNotFound($dto->planId);
        }

        return match ($dto->paymentType) {
            PaymentType::OneTime      => $this->initiateOneTimePayment($userId, $plan),
            PaymentType::Subscription => $this->initiateSubscriptionPayment($userId, $plan),
            default                   => throw SubscriptionPlanException::razorpayError('Invalid payment type.'),
        };
    }

    public function verifyAndActivate(int $userId, VerifyPaymentDTO $dto): UserSubscription
    {
        $verified = match ($dto->paymentType) {
            PaymentType::OneTime => $this->razorpay->verifyOrderSignature(
                (string) $dto->razorpayOrderId,
                $dto->razorpayPaymentId,
                $dto->razorpaySignature,
            ),
            PaymentType::Subscription => $this->razorpay->verifySubscriptionSignature(
                (string) $dto->razorpaySubscriptionId,
                $dto->razorpayPaymentId,
                $dto->razorpaySignature,
            ),
            default => false,
        };

        if (! $verified) {
            throw SubscriptionPlanException::invalidSignature();
        }

        return DB::transaction(function () use ($userId, $dto): UserSubscription {
            $query = UserSubscription::where('user_id', $userId)
                ->where('status', SubscriptionStatus::Pending->value);

            if ($dto->paymentType === PaymentType::OneTime) {
                $query->where('razorpay_order_id', $dto->razorpayOrderId);
            } else {
                $query->where('razorpay_subscription_id', $dto->razorpaySubscriptionId);
            }

            $subscription = $query->firstOrFail();
            $activated    = $this->repository->activateSubscription($subscription, $dto->razorpayPaymentId);

            Log::info('Subscription activated', [
                'user_id'      => $userId,
                'plan_id'      => $activated->plan_id,
                'payment_type' => $dto->paymentType->value,
                'end_date'     => $activated->end_date?->toDateString(),
            ]);

            return $activated;
        });
    }

    public function currentSubscription(int $userId): ?UserSubscription
    {
        return $this->repository->findActivePaidSubscription($userId);
    }

    /** @return array<int, array<string, mixed>> */
    public function getTransactionHistory(int $userId): array
    {
        return UserSubscription::where('user_id', $userId)
            ->with('plan:id,name,slug,price,one_time_price,currency,billing_cycle')
            ->orderByDesc('created_at')
            ->get()
            ->map(function (UserSubscription $s): array {
                $paymentProvider = $s->payment_provider instanceof \App\Enums\PaymentProvider
                    ? $s->payment_provider->value
                    : (string) $s->payment_provider;
                $paymentType = $s->payment_type instanceof PaymentType
                    ? $s->payment_type->value
                    : (string) $s->payment_type;
                $amountPaid = $paymentProvider === \App\Enums\PaymentProvider::Free->value
                    ? 0
                    : ($paymentType === PaymentType::OneTime->value
                        ? ($s->plan?->one_time_price ?? $s->plan?->price ?? 0)
                        : ($s->plan?->price ?? 0));

                return [
                    'id'                       => $s->id,
                    'plan_name'                => $s->plan?->name ?? '—',
                    'plan_slug'                => $s->plan?->slug ?? '—',
                    'price'                    => $amountPaid,
                    'currency'                 => $s->plan?->currency ?? 'INR',
                    'billing_cycle'            => $s->plan?->billing_cycle ?? '—',
                    'status'                   => $s->status instanceof SubscriptionStatus ? $s->status->value : (string) $s->status,
                    'payment_provider'         => $paymentProvider,
                    'payment_type'             => $paymentType,
                    'auto_renew'               => (bool) $s->auto_renew,
                    'razorpay_order_id'        => $s->razorpay_order_id,
                    'razorpay_subscription_id' => $s->razorpay_subscription_id,
                    'razorpay_payment_id'      => $s->razorpay_payment_id,
                    'start_date'               => $s->start_date?->toDateString(),
                    'end_date'                 => $s->end_date?->toDateString(),
                    'created_at'               => $s->created_at?->toDateTimeString(),
                ];
            })
            ->toArray();
    }

    public function cancelActiveSubscription(int $userId): void
    {
        DB::transaction(function () use ($userId): void {
            $active = UserSubscription::where('user_id', $userId)
                ->where('status', SubscriptionStatus::Active->value)
                ->whereHas('plan', fn ($q) => $q->where('price', '>', 0))
                ->latest()
                ->first();

            if ($active === null) {
                return;
            }

            if ($active->payment_type !== PaymentType::Subscription) {
                throw SubscriptionPlanException::oneTimeNotCancellable();
            }

            // Cancel on Razorpay side for recurring subscriptions
            if ($active->razorpay_subscription_id) {
                $this->razorpay->cancelSubscription($active->razorpay_subscription_id);
            }

            $active->update(['status' => SubscriptionStatus::Cancelled->value]);

            $this->assignFreePlan($userId);

            Log::info('Subscription cancelled', ['user_id' => $userId, 'subscription_id' => $active->id]);
        });
    }

    // ── Private helpers ───────────────────────────────────────────────────────

    private function initiateOneTimePayment(int $userId, SubscriptionPlan $plan): array
    {
        $amount = (float) ($plan->one_time_price ?? $plan->price);

        $order = $this->razorpay->createOrder(
            amountInRupees: $amount,
            currency:       $plan->currency,
            receipt:        "user_{$userId}_plan_{$plan->id}_onetime",
        );

        DB::transaction(function () use ($userId, $plan, $order): void {
            UserSubscription::where('user_id', $userId)
                ->where('status', SubscriptionStatus::Pending->value)
                ->update(['status' => SubscriptionStatus::Cancelled->value]);

            $this->repository->createPendingSubscription(
                userId:      $userId,
                planId:      $plan->id,
                paymentType: PaymentType::OneTime,
                razorpayOrderId: $order['id'],
            );
        });

        Log::info('One-time payment initiated', ['user_id' => $userId, 'plan_id' => $plan->id, 'order_id' => $order['id']]);

        return [
            'payment_type' => PaymentType::OneTime->value,
            'order_id'     => $order['id'],
            'amount'       => $order['amount'],
            'currency'     => $order['currency'],
            'plan_name'    => $plan->name,
            'key_id'       => config('services.razorpay.key_id'),
        ];
    }

    private function initiateSubscriptionPayment(int $userId, SubscriptionPlan $plan): array
    {
        $razorpayPlanId = $this->ensureRazorpayPlanId($plan);

        try {
            $rzpSubscription = $this->razorpay->createSubscription($razorpayPlanId);
        } catch (SubscriptionPlanException $e) {
            if (! $this->isStalePlanError($e)) {
                throw $e;
            }

            Log::warning('Stale Razorpay plan ID detected; recreating plan', [
                'plan_id'          => $plan->id,
                'razorpay_plan_id' => $razorpayPlanId,
                'error'            => $e->getMessage(),
            ]);

            $razorpayPlanId  = $this->ensureRazorpayPlanId($plan, forceRecreate: true);
            $rzpSubscription = $this->razorpay->createSubscription($razorpayPlanId);
        }

        DB::transaction(function () use ($userId, $plan, $rzpSubscription): void {
            UserSubscription::where('user_id', $userId)
                ->where('status', SubscriptionStatus::Pending->value)
                ->update(['status' => SubscriptionStatus::Cancelled->value]);

            $this->repository->createPendingSubscription(
                userId:                $userId,
                planId:                $plan->id,
                paymentType:           PaymentType::Subscription,
                razorpaySubscriptionId: $rzpSubscription['id'],
            );
        });

        Log::info('Subscription payment initiated', ['user_id' => $userId, 'plan_id' => $plan->id, 'rzp_sub_id' => $rzpSubscription['id']]);

        return [
            'payment_type'    => PaymentType::Subscription->value,
            'subscription_id' => $rzpSubscription['id'],
            'amount'          => (int) round((float) $plan->price * 100),
            'currency'        => $plan->currency,
            'plan_name'       => $plan->name,
            'key_id'          => config('services.razorpay.key_id'),
        ];
    }

    private function ensureRazorpayPlanId(SubscriptionPlan $plan, bool $forceRecreate = false): string
    {
        if (! $forceRecreate && $plan->razorpay_plan_id !== null && $plan->razorpay_plan_id !== '') {
            return $plan->razorpay_plan_id;
        }

        $period = match ($plan->billing_cycle) {
            'monthly' => 'monthly',
            'yearly'  => 'yearly',
            'weekly'  => 'weekly',
            default   => 'monthly',
        };

        $razorpayPlanId = $this->razorpay->ensureRazorpayPlan(
            name:           $plan->name,
            amountInRupees: (float) $plan->price,
            currency:       $plan->currency,
            period:         $period,
        );

        $plan->update(['razorpay_plan_id' => $razorpayPlanId]);

        return $razorpayPlanId;
    }

    private function isStalePlanError(SubscriptionPlanException $e): bool
    {
        $message = strtolower($e->getMessage());

        return str_contains($message, 'invalid')
            || str_contains($message, 'could not be found')
            || str_contains($message, 'does not exist');
    }
}
