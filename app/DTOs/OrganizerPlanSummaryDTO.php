<?php

declare(strict_types=1);

namespace App\DTOs;

final readonly class OrganizerPlanSummaryDTO
{
    public function __construct(
        public string  $planSlug,
        public string  $planName,
        public bool    $isPaid,
        public string  $paymentType,       // 'free' | 'one_time' | 'subscription'
        public string  $billingCycle,
        public float   $amount,
        public string  $currency,
        public bool    $autoRenew,
        public ?string $paymentProvider,
        public ?string $startDate,
        public ?string $endDate,           // null for free/forever
        public ?string $razorpayOrderId,
        public ?string $razorpaySubscriptionId,
        public ?string $razorpayPaymentId,
        public ?int    $maxTournaments,
        public int     $activeTournamentsCount,
        public ?int    $maxTeams,
        public ?int    $maxStagesPerTournament,
        public ?int    $maxRoundsPerTournament,
        public ?int    $maxActiveScrimSeries,
        public int     $activeScrimSeriesCount,
        public ?int    $maxScrimSlotDaysAhead,
        public bool    $allowAutoGenerate,
        public bool    $allowBulkSeeding,
        public bool    $allowCustomPointSystem,
        public bool    $allowLiveScorer,
        public bool    $allowWhiteLabelObs,
    ) {}

    /** @return array<string, mixed> */
    public function toArray(): array
    {
        return [
            'plan_slug'                  => $this->planSlug,
            'plan_name'                  => $this->planName,
            'is_paid'                    => $this->isPaid,
            'payment_type'               => $this->paymentType,
            'billing_cycle'              => $this->billingCycle,
            'amount'                     => $this->amount,
            'currency'                   => $this->currency,
            'auto_renew'                 => $this->autoRenew,
            'payment_provider'           => $this->paymentProvider,
            'start_date'                 => $this->startDate,
            'end_date'                   => $this->endDate,
            'razorpay_order_id'          => $this->razorpayOrderId,
            'razorpay_subscription_id'   => $this->razorpaySubscriptionId,
            'razorpay_payment_id'        => $this->razorpayPaymentId,
            'max_tournaments'            => $this->maxTournaments,
            'active_tournaments_count'   => $this->activeTournamentsCount,
            'max_teams'                  => $this->maxTeams,
            'max_stages_per_tournament'  => $this->maxStagesPerTournament,
            'max_rounds_per_tournament'  => $this->maxRoundsPerTournament,
            'max_active_scrim_series'    => $this->maxActiveScrimSeries,
            'active_scrim_series_count'  => $this->activeScrimSeriesCount,
            'max_scrim_slot_days_ahead'  => $this->maxScrimSlotDaysAhead,
            'allow_auto_generate'        => $this->allowAutoGenerate,
            'allow_bulk_seeding'         => $this->allowBulkSeeding,
            'allow_custom_point_system'  => $this->allowCustomPointSystem,
            'allow_live_scorer'          => $this->allowLiveScorer,
            'allow_white_label_obs'      => $this->allowWhiteLabelObs,
        ];
    }
}
