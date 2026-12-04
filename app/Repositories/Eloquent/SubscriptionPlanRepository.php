<?php

declare(strict_types=1);

namespace App\Repositories\Eloquent;

use App\DTOs\SubscriptionPlanDTO;
use App\Exceptions\SubscriptionPlanException;
use App\Models\SubscriptionPlan;
use App\Repositories\Contracts\SubscriptionPlanRepositoryInterface;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Str;

class SubscriptionPlanRepository implements SubscriptionPlanRepositoryInterface
{
    public function all(): Collection
    {
        return SubscriptionPlan::withCount('userSubscriptions')->get();
    }

    public function findById(string $id): SubscriptionPlan
    {
        $plan = SubscriptionPlan::with('features')->find($id);

        if (! $plan) {
            throw SubscriptionPlanException::notFound($id);
        }

        return $plan;
    }

    public function create(SubscriptionPlanDTO $dto): SubscriptionPlan
    {
        return SubscriptionPlan::create([
            'name'            => $dto->name,
            'slug'            => $dto->slug ?: Str::slug($dto->name),
            'price'                 => $dto->price,
            'actual_price'          => $dto->actualPrice,
            'one_time_price'        => $dto->oneTimePrice,
            'one_time_actual_price' => $dto->oneTimeActualPrice,
            'currency'              => $dto->currency,
            'billing_cycle'   => $dto->billingCycle,
            'is_active'       => $dto->isActive,
            'max_teams'       => $dto->maxTeams,
            'max_tournaments' => $dto->maxTournaments,
            'description'     => $dto->description,
        ]);
    }

    public function update(SubscriptionPlan $plan, SubscriptionPlanDTO $dto): SubscriptionPlan
    {
        $billingChanged = (float) $plan->price !== $dto->price
            || $plan->currency !== $dto->currency
            || $plan->billing_cycle !== $dto->billingCycle;

        $plan->update([
            'name'                  => $dto->name,
            'slug'                  => $dto->slug ?: Str::slug($dto->name),
            'price'                 => $dto->price,
            'actual_price'          => $dto->actualPrice,
            'one_time_price'        => $dto->oneTimePrice,
            'one_time_actual_price' => $dto->oneTimeActualPrice,
            'currency'              => $dto->currency,
            'billing_cycle'         => $dto->billingCycle,
            'is_active'             => $dto->isActive,
            'max_teams'             => $dto->maxTeams,
            'max_tournaments'       => $dto->maxTournaments,
            'description'           => $dto->description,
            ...($billingChanged ? ['razorpay_plan_id' => null] : []),
        ]);

        return $plan->fresh('features');
    }

    public function delete(SubscriptionPlan $plan): void
    {
        $plan->delete();
    }

    public function syncFeatures(SubscriptionPlan $plan, array $featurePivot): SubscriptionPlan
    {
        // featurePivot: ['feature-uuid' => ['value' => 'some value'], ...]
        $plan->features()->sync($featurePivot);

        return $plan->fresh('features');
    }
}
