<?php

declare(strict_types=1);

namespace App\Repositories\Contracts;

use App\DTOs\SubscriptionFeatureDTO;
use App\Models\SubscriptionFeature;
use Illuminate\Database\Eloquent\Collection;

interface SubscriptionFeatureRepositoryInterface
{
    public function all(): Collection;

    public function findById(string $id): SubscriptionFeature;

    public function create(SubscriptionFeatureDTO $dto): SubscriptionFeature;

    public function update(SubscriptionFeature $feature, SubscriptionFeatureDTO $dto): SubscriptionFeature;

    public function delete(SubscriptionFeature $feature): void;
}
