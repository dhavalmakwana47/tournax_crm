<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Exceptions\SubscriptionPlanException;
use App\Services\OrganizerSubscriptionService;
use App\Services\PlanQuotaService;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response as InertiaResponse;

class OrganizerMyPlanController extends Controller
{
    public function __construct(
        private readonly PlanQuotaService $planQuotaService,
        private readonly OrganizerSubscriptionService $subscriptionService,
    ) {}

    public function __invoke(Request $request): InertiaResponse
    {
        $userId  = (int) $request->user()->id;
        $summary = $this->planQuotaService->getOrganizerPlanSummary($userId);
        $plans   = $this->subscriptionService->listPlans();
        $transactions = $this->subscriptionService->getTransactionHistory($userId);

        return Inertia::render('Organizer/MyPlan', [
            'summary'      => $summary->toArray(),
            'plans'        => $plans->load('features')->values()->toArray(),
            'transactions' => $transactions,
        ]);
    }

    public function cancel(Request $request): \Illuminate\Http\RedirectResponse
    {
        try {
            $this->subscriptionService->cancelActiveSubscription((int) $request->user()->id);
        } catch (SubscriptionPlanException $e) {
            return back()->with('error', $e->getMessage());
        }

        return back()->with('success', 'Subscription cancelled. You have been moved to the Free plan.');
    }
}
