<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\DTOs\SubscriptionFeatureDTO;
use App\Http\Requests\SubscriptionFeature\StoreSubscriptionFeatureRequest;
use App\Http\Requests\SubscriptionFeature\UpdateSubscriptionFeatureRequest;
use App\Http\Resources\SubscriptionFeatureResource;
use App\Models\SubscriptionFeature;
use App\Services\SubscriptionFeatureService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\View\View;

class SubscriptionFeatureController extends Controller
{
    public function __construct(
        private readonly SubscriptionFeatureService $featureService,
    ) {}

    public function index(): AnonymousResourceCollection
    {
        return SubscriptionFeatureResource::collection($this->featureService->list());
    }

    public function webIndex(): View
    {
        return view('subscription-features.index');
    }

    public function create(): View
    {
        return view('subscription-features.create');
    }

    public function edit(string $subscription_feature): View
    {
        return view('subscription-features.edit', [
            'feature' => SubscriptionFeature::findOrFail($subscription_feature),
        ]);
    }

    public function datatable(): JsonResponse
    {
        $query = SubscriptionFeature::query();

        return datatables()->eloquent($query)
            ->addColumn('actions', fn($f) => $f->id)
            ->toJson();
    }

    public function show(string $id): SubscriptionFeatureResource
    {
        return new SubscriptionFeatureResource($this->featureService->find($id));
    }

    public function store(StoreSubscriptionFeatureRequest $request): SubscriptionFeatureResource
    {
        $feature = $this->featureService->create(SubscriptionFeatureDTO::fromRequest($request->validated()));

        return new SubscriptionFeatureResource($feature);
    }

    public function update(UpdateSubscriptionFeatureRequest $request, string $subscription_feature): SubscriptionFeatureResource
    {
        $feature = $this->featureService->update($subscription_feature, SubscriptionFeatureDTO::fromRequest($request->validated()));

        return new SubscriptionFeatureResource($feature);
    }

    public function destroy(string $subscription_feature): JsonResponse
    {
        $this->featureService->delete($subscription_feature);

        return response()->json(['message' => 'Subscription feature deleted.']);
    }
}
