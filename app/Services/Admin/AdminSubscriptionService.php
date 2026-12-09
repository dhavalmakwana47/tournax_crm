<?php

declare(strict_types=1);

namespace App\Services\Admin;

use App\DTOs\Admin\AdminAssignSubscriptionDTO;
use App\DTOs\Admin\AdminSubscriptionFilterDTO;
use App\DTOs\Admin\AdminUpdateSubscriptionStatusDTO;
use App\Enums\PaymentProvider;
use App\Enums\PaymentType;
use App\Enums\SubscriptionStatus;
use App\Exceptions\UserSubscriptionException;
use App\Models\UserSubscription;
use App\Repositories\Contracts\AdminSubscriptionRepositoryInterface;
use App\Repositories\Contracts\SubscriptionFeatureRepositoryInterface;
use App\Repositories\Contracts\SubscriptionPlanRepositoryInterface;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class AdminSubscriptionService
{
    public function __construct(
        private readonly AdminSubscriptionRepositoryInterface $repository,
        private readonly SubscriptionPlanRepositoryInterface $planRepository,
        private readonly SubscriptionFeatureRepositoryInterface $featureRepository,
    ) {}

    /**
     * @return array<string, mixed>
     */
    public function getIndexPayload(): array
    {
        $plans = $this->planRepository->all();

        return [
            'plans'            => $plans,
            'assignablePlans'  => $plans->where('is_custom', false)->values(),
            'features'         => $this->featureRepository->all(),
            'users'            => $this->repository->searchUsersForAssignment(null, 50),
            'statusCounts'     => $this->repository->countAllGroupedByStatus(),
            'paidSummary'      => $this->repository->getPaidSummary(),
            'statuses'         => SubscriptionStatus::cases(),
            'paymentProviders' => PaymentProvider::cases(),
            'paymentTypes'     => PaymentType::cases(),
        ];
    }

    public function searchUsers(?string $query = null): Collection
    {
        return $this->repository->searchUsersForAssignment($query, 30);
    }

    public function getDatatableQuery(AdminSubscriptionFilterDTO $filters): Builder
    {
        return $this->repository->datatableQuery($filters);
    }

    /**
     * @return array{all: int, active: int, pending: int, expired: int, cancelled: int}
     */
    public function getStatusCounts(): array
    {
        return $this->repository->countAllGroupedByStatus();
    }

    /**
     * @return array{paid_active: int, razorpay_total: int}
     */
    public function getPaidSummary(): array
    {
        return $this->repository->getPaidSummary();
    }

    /**
     * @throws UserSubscriptionException
     */
    public function updateStatus(int $subscriptionId, AdminUpdateSubscriptionStatusDTO $dto, int $adminId): UserSubscription
    {
        $subscription   = $this->findOrFail($subscriptionId);
        $previousStatus = $subscription->status?->value ?? (string) $subscription->status;

        $updated = $this->repository->updateStatus($subscription, $dto->status);

        Log::info('Admin updated user subscription status', [
            'admin_id'        => $adminId,
            'subscription_id' => $updated->id,
            'user_id'         => $updated->user_id,
            'previous_status' => $previousStatus,
            'new_status'      => $dto->status->value,
        ]);

        return $updated;
    }

    public function assignSubscription(AdminAssignSubscriptionDTO $dto, int $adminId): UserSubscription
    {
        return DB::transaction(function () use ($dto, $adminId): UserSubscription {
            if ($dto->mode === 'custom') {
                $plan = $this->repository->createCustomPlan([
                    'name'            => $dto->customPlanName,
                    'price'           => $dto->customPrice,
                    'currency'        => $dto->customCurrency,
                    'max_teams'       => $dto->customMaxTeams,
                    'max_tournaments' => $dto->customMaxTournaments,
                    'description'     => $dto->customDescription,
                ], $dto->featurePivot);

                $isPaid = $dto->customPrice > 0;
            } else {
                $plan   = $this->planRepository->findById((string) $dto->planId);
                $isPaid = (float) $plan->price > 0 || (float) ($plan->one_time_price ?? 0) > 0;
            }

            $subscription = $this->repository->assignToUser([
                'user_id'                  => $dto->userId,
                'plan_id'                  => $plan->id,
                'status'                   => $dto->status->value,
                'start_date'               => $dto->startDate,
                'end_date'                 => $dto->endDate,
                'auto_renew'               => false,
                'payment_provider'         => PaymentProvider::Manual->value,
                'payment_type'             => $isPaid ? PaymentType::OneTime->value : PaymentType::Free->value,
                'provider_subscription_id' => $dto->referenceNote,
            ], $dto->cancelPreviousActive);

            Log::info('Admin assigned subscription plan to user', [
                'admin_id'        => $adminId,
                'subscription_id' => $subscription->id,
                'user_id'         => $dto->userId,
                'plan_id'         => $plan->id,
                'mode'            => $dto->mode,
                'status'          => $dto->status->value,
            ]);

            return $subscription;
        });
    }

    /**
     * @throws UserSubscriptionException
     */
    private function findOrFail(int $subscriptionId): UserSubscription
    {
        try {
            return $this->repository->findById($subscriptionId);
        } catch (ModelNotFoundException) {
            throw UserSubscriptionException::notFound($subscriptionId);
        }
    }
}

