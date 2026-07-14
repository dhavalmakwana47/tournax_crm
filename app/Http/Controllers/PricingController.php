<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Repositories\Contracts\SubscriptionPlanRepositoryInterface;
use Inertia\Inertia;
use Inertia\Response as InertiaResponse;

class PricingController extends Controller
{
    public function __construct(
        private readonly SubscriptionPlanRepositoryInterface $repository
    ) {}

    /**
     * Show the subscription plans and pricing options.
     */
    public function __invoke(): InertiaResponse
    {
        // Load the plans with their associated features
        $plans = $this->repository->all()->load('features');

        // Filter only active plans and reset index keys for array conversion
        $activePlans = $plans->where('is_active', true)->values();

        return Inertia::render('Pricing', [
            'plans' => $activePlans->toArray(),
        ]);
    }
}
