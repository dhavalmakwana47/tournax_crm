<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\DTOs\SubscriptionPlanDTO;
use App\Http\Requests\SubscriptionPlan\StoreSubscriptionPlanRequest;
use App\Http\Requests\SubscriptionPlan\UpdateSubscriptionPlanRequest;
use App\Http\Resources\SubscriptionPlanResource;
use App\Models\SubscriptionFeature;
use App\Models\SubscriptionPlan;
use App\Services\SubscriptionPlanService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\View\View;

class SubscriptionPlanController extends Controller
{
    public function __construct(
        private readonly SubscriptionPlanService $planService,
    ) {}

    public function index(): AnonymousResourceCollection
    {
        return SubscriptionPlanResource::collection($this->planService->list());
    }

    public function webIndex(): View
    {
        return view('subscription-plans.index');
    }

    public function create(): View
    {
        return view('subscription-plans.create', [
            'features' => SubscriptionFeature::orderBy('name')->get(),
        ]);
    }

    public function edit(string $subscription_plan): View
    {
        return view('subscription-plans.edit', [
            'plan'     => SubscriptionPlan::with('features')->findOrFail($subscription_plan),
            'features' => SubscriptionFeature::orderBy('name')->get(),
        ]);
    }

    public function datatable(): JsonResponse
    {
        $query = SubscriptionPlan::withCount('userSubscriptions');

        return datatables()->eloquent($query)
            ->addColumn('actions', fn($p) => $p->id)
            ->toJson();
    }

    public function show(string $id): SubscriptionPlanResource
    {
        return new SubscriptionPlanResource($this->planService->find($id));
    }

    public function store(StoreSubscriptionPlanRequest $request): SubscriptionPlanResource
    {
        $plan = $this->planService->create(SubscriptionPlanDTO::fromRequest($request->validated()));

        return new SubscriptionPlanResource($plan);
    }

    public function update(UpdateSubscriptionPlanRequest $request, string $subscription_plan): SubscriptionPlanResource
    {
        $plan = $this->planService->update($subscription_plan, SubscriptionPlanDTO::fromRequest($request->validated()));

        return new SubscriptionPlanResource($plan);
    }

    public function destroy(string $subscription_plan): JsonResponse
    {
        $this->planService->delete($subscription_plan);

        return response()->json(['message' => 'Subscription plan deleted.']);
    }
}
