<?php

declare(strict_types=1);

namespace App\Repositories\Contracts;

use App\DTOs\SubscriptionPlanDTO;
use App\Models\SubscriptionPlan;
use Illuminate\Database\Eloquent\Collection;

interface SubscriptionPlanRepositoryInterface
{
    public function all(): Collection;

    public function findById(string $id): SubscriptionPlan;

    public function create(SubscriptionPlanDTO $dto): SubscriptionPlan;

    public function update(SubscriptionPlan $plan, SubscriptionPlanDTO $dto): SubscriptionPlan;

    public function delete(SubscriptionPlan $plan): void;

    public function syncFeatures(SubscriptionPlan $plan, array $featurePivot): SubscriptionPlan;
}
