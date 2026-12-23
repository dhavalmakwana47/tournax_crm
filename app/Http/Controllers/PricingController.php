<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Enums\RoleEnum;
use App\Repositories\Contracts\SubscriptionPlanRepositoryInterface;
use App\Services\PlanQuotaService;
use App\Services\Seo\SeoService;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response as InertiaResponse;

class PricingController extends Controller
{
    public function __construct(
        private readonly SubscriptionPlanRepositoryInterface $planRepository,
        private readonly PlanQuotaService $planQuotaService,
        private readonly SeoService $seoService,
    ) {}

    public function __invoke(Request $request): InertiaResponse
    {
        $plans       = $this->planRepository->all()->load('features');
        $activePlans = $plans->where('is_active', true)->where('is_custom', false)->values();

        $currentPlanSlug = null;
        $user            = $request->user();

        if ($user !== null && $user->hasRole(RoleEnum::Organizer->value)) {
            $currentPlanSlug = $this->planQuotaService
                ->getOrganizerPlanSummary((int) $user->id)
                ->planSlug;
        }

        return Inertia::render('Pricing', [
            'plans'           => $activePlans->toArray(),
            'currentPlanSlug' => $currentPlanSlug,
        ])->with('seo', $seo = $this->seoService->forPricing())->withViewData('seo', $seo);
    }
}
