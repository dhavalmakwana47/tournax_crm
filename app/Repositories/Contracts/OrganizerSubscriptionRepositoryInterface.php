<?php

declare(strict_types=1);

namespace App\Repositories\Contracts;

use App\Enums\PaymentType;
use App\Models\SubscriptionPlan;
use App\Models\UserSubscription;

interface OrganizerSubscriptionRepositoryInterface
{
    public function findFreePlan(): ?SubscriptionPlan;

    public function findPlanById(int $id): ?SubscriptionPlan;

    public function findActivePaidSubscription(int $userId): ?UserSubscription;

    public function createFreeSubscription(int $userId, int $planId): UserSubscription;

    public function createPendingSubscription(
        int         $userId,
        int         $planId,
        PaymentType $paymentType,
        ?string     $razorpayOrderId        = null,
        ?string     $razorpaySubscriptionId = null,
    ): UserSubscription;

    public function activateSubscription(UserSubscription $subscription, string $razorpayPaymentId): UserSubscription;

    /** @return \Illuminate\Database\Eloquent\Collection<int, SubscriptionPlan> */
    public function allActivePlans(): \Illuminate\Database\Eloquent\Collection;
}
