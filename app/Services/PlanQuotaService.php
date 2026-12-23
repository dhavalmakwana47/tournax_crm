<?php

declare(strict_types=1);

namespace App\Services;

use App\DTOs\OrganizerPlanSummaryDTO;
use App\Enums\PaymentProvider;
use App\Enums\PaymentType;
use App\Enums\ScrimSeriesStatus;
use App\Enums\TournamentStatus;
use App\Exceptions\PlanQuotaException;
use App\Models\ScrimSeries;
use App\Models\SubscriptionPlan;
use App\Models\Tournament;
use App\Repositories\Contracts\PlanQuotaRepositoryInterface;
use Carbon\Carbon;

final readonly class PlanQuotaService
{
    public function __construct(
        private PlanQuotaRepositoryInterface $repository,
    ) {}

    public function getOrganizerPlanSummary(int $organizerId): OrganizerPlanSummaryDTO
    {
        $subscription = $this->repository->findActiveUserSubscription($organizerId);
        $defaultSlug  = (string) config('plans.default_slug', 'free-starter');
        $plan         = $subscription?->plan ?? $this->repository->findPlanBySlug($defaultSlug);

        if ($subscription === null && $plan !== null) {
            $subscription = $this->repository->ensureActiveFreeSubscription($organizerId, (int) $plan->id);
        }

        $slug         = $plan?->slug ?? $defaultSlug;
        $tierDefaults = $this->resolveTierDefaults($slug, $defaultSlug);

        $maxTournaments = $plan !== null
            ? ($plan->max_tournaments !== null ? (int) $plan->max_tournaments : null)
            : ($tierDefaults['max_tournaments'] ?? null);
        $maxTeams       = $plan !== null
            ? ($plan->max_teams !== null ? (int) $plan->max_teams : null)
            : ($tierDefaults['max_teams'] ?? null);
        $isPaid         = $plan !== null ? ((float) $plan->price > 0) : ($slug !== $defaultSlug);

        $paymentType            = PaymentType::Free->value;
        $startDate              = null;
        $endDate                = null;
        $autoRenew              = false;
        $paymentProvider        = PaymentProvider::Free->value;
        $razorpayOrderId        = null;
        $razorpaySubscriptionId = null;
        $razorpayPaymentId      = null;

        if ($subscription !== null) {
            $paymentType = $subscription->payment_type instanceof PaymentType
                ? $subscription->payment_type->value
                : (string) ($subscription->payment_type ?? PaymentType::Free->value);
            $paymentProvider = $subscription->payment_provider instanceof PaymentProvider
                ? $subscription->payment_provider->value
                : ($subscription->payment_provider !== null ? (string) $subscription->payment_provider : PaymentProvider::Free->value);
            $startDate              = $subscription->start_date?->toDateString();
            $endDate                = $subscription->end_date?->toDateString();
            $autoRenew              = (bool) $subscription->auto_renew;
            $razorpayOrderId        = $subscription->razorpay_order_id;
            $razorpaySubscriptionId = $subscription->razorpay_subscription_id;
            $razorpayPaymentId      = $subscription->razorpay_payment_id;
        }

        $billingCycle = (string) ($plan?->billing_cycle ?? ($isPaid ? 'monthly' : 'forever'));
        $currency     = (string) ($plan?->currency ?? 'INR');
        $amount       = 0.0;
        if ($plan !== null && $isPaid) {
            $amount = $paymentType === PaymentType::OneTime->value
                ? (float) ($plan->one_time_price ?? $plan->price)
                : (float) $plan->price;
        }

        $featureMap = $this->extractFeatureMap($plan);

        $activeStatuses = (array) config('plans.active_tournament_statuses', ['draft', 'published', 'live']);
        $activeCount    = $this->repository->countActiveTournamentsForOrganizer($organizerId, $activeStatuses);
        $activeScrimStatuses = (array) config('plans.active_scrim_series_statuses', ['active', 'paused']);
        $activeScrimCount = 0;
        try {
            if (\Illuminate\Support\Facades\Schema::hasTable('scrim_series')) {
                $activeScrimCount = ScrimSeries::query()
                    ->where('created_by', $organizerId)
                    ->whereIn('status', $activeScrimStatuses)
                    ->count();
            }
        } catch (\Throwable) {
            $activeScrimCount = 0;
        }

        return new OrganizerPlanSummaryDTO(
            planSlug: $slug,
            planName: $plan?->name ?? (string) ($tierDefaults['name'] ?? 'Free Starter'),
            isPaid: $isPaid,
            paymentType: $paymentType,
            billingCycle: $billingCycle,
            amount: $amount,
            currency: $currency,
            autoRenew: $autoRenew,
            paymentProvider: $paymentProvider,
            startDate: $startDate,
            endDate: $endDate,
            razorpayOrderId: $razorpayOrderId,
            razorpaySubscriptionId: $razorpaySubscriptionId,
            razorpayPaymentId: $razorpayPaymentId,
            maxTournaments: $maxTournaments,
            activeTournamentsCount: $activeCount,
            maxTeams: $maxTeams,
            maxStagesPerTournament: $this->resolveFeatureLimit($featureMap, 'Max Stages Per Tournament', $tierDefaults['max_stages_per_tournament'] ?? null),
            maxRoundsPerTournament: $this->resolveFeatureLimit($featureMap, 'Max Rounds Per Tournament', $tierDefaults['max_rounds_per_tournament'] ?? null),
            maxActiveScrimSeries: $this->resolveFeatureLimit($featureMap, 'Max Active Scrim Series', $tierDefaults['max_active_scrim_series'] ?? null),
            activeScrimSeriesCount: $activeScrimCount,
            maxScrimSlotDaysAhead: $this->resolveFeatureLimit($featureMap, 'Max Scrim Slot Days Ahead', $tierDefaults['max_scrim_slot_days_ahead'] ?? null),
            allowAutoGenerate: $this->resolveFeatureBool($featureMap, 'Auto-Generate Groups & Matches', (bool) ($tierDefaults['allow_auto_generate'] ?? false)),
            allowBulkSeeding: $this->resolveFeatureBool($featureMap, 'Bulk Seeding & Auto-Distribute', (bool) ($tierDefaults['allow_bulk_seeding'] ?? false)),
            allowCustomPointSystem: $this->resolveFeatureBool($featureMap, 'Custom Point Systems', (bool) ($tierDefaults['allow_custom_point_system'] ?? false)),
            allowLiveScorer: $this->resolveFeatureBool($featureMap, 'Live Scorer & OBS Overlay', (bool) ($tierDefaults['allow_live_scorer'] ?? false)),
            allowWhiteLabelObs: $this->resolveFeatureBool($featureMap, 'White-Label OBS Overlay', (bool) ($tierDefaults['allow_white_label_obs'] ?? false)),
        );
    }

    public function assertCanCreateScrimSeries(int $organizerId): void
    {
        $summary = $this->getOrganizerPlanSummary($organizerId);

        if ($summary->maxActiveScrimSeries !== null && $summary->activeScrimSeriesCount >= $summary->maxActiveScrimSeries) {
            throw new PlanQuotaException(
                "Your {$summary->planName} plan allows up to {$summary->maxActiveScrimSeries} active scrim series ({$summary->activeScrimSeriesCount} active). Close a series or upgrade your plan.",
                'max_active_scrim_series',
            );
        }
    }

    public function assertCanActivateScrimSeries(int $organizerId, ScrimSeries $series): void
    {
        $current = $series->status instanceof ScrimSeriesStatus
            ? $series->status->value
            : (string) $series->status;

        if ($current === ScrimSeriesStatus::Active->value) {
            return;
        }

        $summary = $this->getOrganizerPlanSummary($organizerId);
        if ($summary->maxActiveScrimSeries === null) {
            return;
        }

        $currentlyActiveCount = ScrimSeries::query()
            ->where('created_by', $organizerId)
            ->where('status', ScrimSeriesStatus::Active->value)
            ->where('id', '!=', $series->id)
            ->count();

        if ($currentlyActiveCount >= $summary->maxActiveScrimSeries) {
            throw new PlanQuotaException(
                "Your {$summary->planName} plan allows up to {$summary->maxActiveScrimSeries} active scrim series ({$currentlyActiveCount} currently active). Pause or close another active series, or upgrade your plan.",
                'max_active_scrim_series',
            );
        }
    }

    public function getEffectiveScrimHorizonDays(int $organizerId, int $requestedDays): int
    {
        $days = max(1, $requestedDays);
        $summary = $this->getOrganizerPlanSummary($organizerId);

        if ($summary->maxScrimSlotDaysAhead === null) {
            return $days;
        }

        return min($days, max(1, $summary->maxScrimSlotDaysAhead));
    }

    public function assertScrimSessionDateAllowed(int $organizerId, Carbon $date): void
    {
        $summary = $this->getOrganizerPlanSummary($organizerId);
        if ($summary->maxScrimSlotDaysAhead === null) {
            return;
        }

        $maxDate = Carbon::today()->addDays(max(1, $summary->maxScrimSlotDaysAhead));
        if ($date->copy()->startOfDay()->gt($maxDate)) {
            throw new PlanQuotaException(
                "Your {$summary->planName} plan allows scrim slots up to {$summary->maxScrimSlotDaysAhead} day(s) ahead (through {$maxDate->toDateString()}). Upgrade your plan to schedule further ahead.",
                'max_scrim_slot_days_ahead',
            );
        }
    }

    public function assertCanCreateTournament(int $organizerId, int $requestedMaxTeams): void
    {
        $summary = $this->getOrganizerPlanSummary($organizerId);

        if ($summary->maxTournaments !== null && $summary->activeTournamentsCount >= $summary->maxTournaments) {
            throw new PlanQuotaException(
                "Your {$summary->planName} plan allows up to {$summary->maxTournaments} active tournaments at once ({$summary->activeTournamentsCount} active). Mark finished tournaments as Completed or upgrade your plan.",
                'max_tournaments',
            );
        }

        $this->assertMaxTeamsAllowed($summary, $requestedMaxTeams);
    }

    public function assertMaxTeamsWithinPlan(int $organizerId, int $requestedMaxTeams): void
    {
        $summary = $this->getOrganizerPlanSummary($organizerId);
        $this->assertMaxTeamsAllowed($summary, $requestedMaxTeams);
    }

    public function assertCanActivateTournament(
        int $organizerId,
        Tournament $tournament,
        TournamentStatus $targetStatus,
    ): void {
        $activeStatuses = (array) config('plans.active_tournament_statuses', ['draft', 'published', 'live']);
        $currentStatus  = $tournament->status instanceof TournamentStatus
            ? $tournament->status->value
            : (string) $tournament->status;

        $wasActive = in_array($currentStatus, $activeStatuses, true);
        $willBeActive = in_array($targetStatus->value, $activeStatuses, true);

        if ($wasActive || ! $willBeActive) {
            return;
        }

        $summary = $this->getOrganizerPlanSummary($organizerId);
        if ($summary->maxTournaments !== null && $summary->activeTournamentsCount >= $summary->maxTournaments) {
            throw new PlanQuotaException(
                "Your {$summary->planName} plan allows up to {$summary->maxTournaments} active tournaments at once. Complete another active event or upgrade your plan.",
                'max_tournaments',
            );
        }
    }

    public function assertCanAddStage(int $organizerId, int $tournamentId): void
    {
        $summary = $this->getOrganizerPlanSummary($organizerId);

        if ($summary->maxStagesPerTournament === null) {
            return;
        }

        $currentCount = $this->repository->countStagesForTournament($tournamentId);
        if ($currentCount >= $summary->maxStagesPerTournament) {
            throw new PlanQuotaException(
                "Your {$summary->planName} plan allows up to {$summary->maxStagesPerTournament} stage(s) per tournament. Upgrade to Pro Organizer or Esports Suite to add more stages.",
                'max_stages_per_tournament',
            );
        }
    }

    public function assertCanAddRound(int $organizerId, int $tournamentId): void
    {
        $summary = $this->getOrganizerPlanSummary($organizerId);

        if ($summary->maxRoundsPerTournament === null) {
            return;
        }

        $currentCount = $this->repository->countRoundsForTournament($tournamentId);
        if ($currentCount >= $summary->maxRoundsPerTournament) {
            throw new PlanQuotaException(
                "Your {$summary->planName} plan allows up to {$summary->maxRoundsPerTournament} round(s) per tournament. Upgrade to Pro Organizer or Esports Suite to add more rounds.",
                'max_rounds_per_tournament',
            );
        }
    }

    public function assertFeatureEnabled(int $organizerId, string $featureKey, string $actionLabel): void
    {
        $summary = $this->getOrganizerPlanSummary($organizerId);

        $enabled = match ($featureKey) {
            'allow_auto_generate'       => $summary->allowAutoGenerate,
            'allow_bulk_seeding'        => $summary->allowBulkSeeding,
            'allow_custom_point_system' => $summary->allowCustomPointSystem,
            'allow_live_scorer'         => $summary->allowLiveScorer,
            'allow_white_label_obs'     => $summary->allowWhiteLabelObs,
            default                     => false,
        };

        if (! $enabled) {
            throw new PlanQuotaException(
                "{$actionLabel} is available on Pro Organizer and Esports Suite plans (current plan: {$summary->planName}).",
                $featureKey,
            );
        }
    }

    private function assertMaxTeamsAllowed(OrganizerPlanSummaryDTO $summary, int $requestedMaxTeams): void
    {
        if ($summary->maxTeams !== null && $requestedMaxTeams > $summary->maxTeams) {
            throw new PlanQuotaException(
                "Your {$summary->planName} plan supports up to {$summary->maxTeams} teams per tournament (requested {$requestedMaxTeams}). Upgrade your plan for larger lobbies.",
                'max_teams',
            );
        }
    }

    /**
     * @return array<string, mixed>
     */
    private function resolveTierDefaults(string $slug, string $defaultSlug): array
    {
        $tiers = (array) config('plans.tiers', []);

        if (isset($tiers[$slug]) && is_array($tiers[$slug])) {
            return $tiers[$slug];
        }

        if (isset($tiers[$defaultSlug]) && is_array($tiers[$defaultSlug])) {
            return $tiers[$defaultSlug];
        }

        return [];
    }

    /**
     * @return array<string, string>
     */
    private function extractFeatureMap(?SubscriptionPlan $plan): array
    {
        if ($plan === null || ! $plan->relationLoaded('features')) {
            return [];
        }

        $map = [];
        foreach ($plan->features as $feature) {
            $val = $feature->pivot?->value;
            if ($val !== null) {
                $map[strtolower(trim((string) $feature->name))] = trim((string) $val);
            }
        }

        return $map;
    }

    /**
     * @param array<string, string> $featureMap
     */
    private function resolveFeatureLimit(array $featureMap, string $featureName, mixed $default): ?int
    {
        $key = strtolower($featureName);
        if (! isset($featureMap[$key])) {
            return $default !== null ? (int) $default : null;
        }

        $val = strtolower(trim($featureMap[$key]));
        if ($val === 'unlimited' || $val === 'null') {
            return null;
        }

        if (preg_match('/^(\d+)/', $val, $matches) === 1 && (int) $matches[1] > 0) {
            return (int) $matches[1];
        }

        return $default !== null ? (int) $default : null;
    }

    /**
     * @param array<string, string> $featureMap
     */
    private function resolveFeatureBool(array $featureMap, string $featureName, bool $default): bool
    {
        $key = strtolower($featureName);
        if (! isset($featureMap[$key])) {
            return $default;
        }

        $val = strtolower($featureMap[$key]);
        if (in_array($val, ['yes', 'true', '1', 'enabled'], true)) {
            return true;
        }

        if (in_array($val, ['no', 'false', '0', 'disabled', 'none'], true)) {
            return false;
        }

        return $default;
    }
}
