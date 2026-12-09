<?php

declare(strict_types=1);

namespace App\Repositories\Contracts;

use App\DTOs\Admin\AdminSubscriptionFilterDTO;
use App\Enums\SubscriptionStatus;
use App\Models\SubscriptionPlan;
use App\Models\UserSubscription;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;

interface AdminSubscriptionRepositoryInterface
{
    public function datatableQuery(AdminSubscriptionFilterDTO $filters): Builder;

    /**
     * @return array{all: int, active: int, pending: int, expired: int, cancelled: int}
     */
    public function countAllGroupedByStatus(): array;

    /**
     * @return array{paid_active: int, razorpay_total: int}
     */
    public function getPaidSummary(): array;

    public function findById(int $subscriptionId): UserSubscription;

    public function updateStatus(UserSubscription $subscription, SubscriptionStatus $status): UserSubscription;

    public function searchUsersForAssignment(?string $query = null, int $limit = 50): Collection;

    /**
     * @param array<string, mixed> $planData
     * @param array<int, array{value: string}> $featurePivot
     */
    public function createCustomPlan(array $planData, array $featurePivot): SubscriptionPlan;

    /**
     * @param array<string, mixed> $subscriptionData
     */
    public function assignToUser(array $subscriptionData, bool $cancelPreviousActive): UserSubscription;
}

