<?php

declare(strict_types=1);

namespace App\Services;

use App\DTOs\SubscriptionFeatureDTO;
use App\Models\SubscriptionFeature;
use App\Repositories\Contracts\SubscriptionFeatureRepositoryInterface;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class SubscriptionFeatureService
{
    public function __construct(
        private readonly SubscriptionFeatureRepositoryInterface $featureRepository,
    ) {}

    public function list(): Collection
    {
        return $this->featureRepository->all();
    }

    public function find(string $id): SubscriptionFeature
    {
        return $this->featureRepository->findById($id);
    }

    public function create(SubscriptionFeatureDTO $dto): SubscriptionFeature
    {
        return DB::transaction(function () use ($dto): SubscriptionFeature {
            $feature = $this->featureRepository->create($dto);

            Log::info('Subscription feature created', ['feature' => $feature->name]);

            return $feature;
        });
    }

    public function update(string $id, SubscriptionFeatureDTO $dto): SubscriptionFeature
    {
        return DB::transaction(function () use ($id, $dto): SubscriptionFeature {
            $feature = $this->featureRepository->findById($id);
            $feature = $this->featureRepository->update($feature, $dto);

            Log::info('Subscription feature updated', ['feature' => $feature->name]);

            return $feature;
        });
    }

    public function delete(string $id): void
    {
        DB::transaction(function () use ($id): void {
            $feature = $this->featureRepository->findById($id);
            $this->featureRepository->delete($feature);

            Log::info('Subscription feature deleted', ['feature' => $feature->name]);
        });
    }
}
