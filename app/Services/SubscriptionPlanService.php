<?php

declare(strict_types=1);

namespace App\Services;

use App\DTOs\SubscriptionPlanDTO;
use App\Exceptions\SubscriptionPlanException;
use App\Models\SubscriptionPlan;
use App\Repositories\Contracts\SubscriptionPlanRepositoryInterface;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class SubscriptionPlanService
{
    public function __construct(
        private readonly SubscriptionPlanRepositoryInterface $planRepository,
    ) {}

    public function list(): Collection
    {
        return $this->planRepository->all();
    }

    public function find(string $id): SubscriptionPlan
    {
        return $this->planRepository->findById($id);
    }

    public function create(SubscriptionPlanDTO $dto): SubscriptionPlan
    {
        return DB::transaction(function () use ($dto): SubscriptionPlan {
            $plan = $this->planRepository->create($dto);
            $plan = $this->planRepository->syncFeatures($plan, $dto->featurePivot);

            Log::info('Subscription plan created', ['plan' => $plan->name]);

            return $plan;
        });
    }

    public function update(string $id, SubscriptionPlanDTO $dto): SubscriptionPlan
    {
        return DB::transaction(function () use ($id, $dto): SubscriptionPlan {
            $plan = $this->planRepository->findById($id);
            $plan = $this->planRepository->update($plan, $dto);
            $plan = $this->planRepository->syncFeatures($plan, $dto->featurePivot);

            Log::info('Subscription plan updated', ['plan' => $plan->name]);

            return $plan;
        });
    }

    public function delete(string $id): void
    {
        DB::transaction(function () use ($id): void {
            $plan = $this->planRepository->findById($id);

            if ($plan->userSubscriptions()->exists()) {
                throw SubscriptionPlanException::hasActiveSubscriptions($plan->name);
            }

            $this->planRepository->delete($plan);

            Log::info('Subscription plan deleted', ['plan' => $plan->name]);
        });
    }
}
