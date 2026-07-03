<?php

declare(strict_types=1);

namespace App\Repositories\Eloquent;

use App\DTOs\SubscriptionFeatureDTO;
use App\Exceptions\SubscriptionFeatureException;
use App\Models\SubscriptionFeature;
use App\Repositories\Contracts\SubscriptionFeatureRepositoryInterface;
use Illuminate\Database\Eloquent\Collection;

class SubscriptionFeatureRepository implements SubscriptionFeatureRepositoryInterface
{
    public function all(): Collection
    {
        return SubscriptionFeature::all();
    }

    public function findById(string $id): SubscriptionFeature
    {
        $feature = SubscriptionFeature::find($id);

        if (! $feature) {
            throw SubscriptionFeatureException::notFound($id);
        }

        return $feature;
    }

    public function create(SubscriptionFeatureDTO $dto): SubscriptionFeature
    {
        return SubscriptionFeature::create([
            'name'        => $dto->name,
            'description' => $dto->description,
        ]);
    }

    public function update(SubscriptionFeature $feature, SubscriptionFeatureDTO $dto): SubscriptionFeature
    {
        $feature->update([
            'name'        => $dto->name,
            'description' => $dto->description,
        ]);

        return $feature->fresh();
    }

    public function delete(SubscriptionFeature $feature): void
    {
        $feature->delete();
    }
}
