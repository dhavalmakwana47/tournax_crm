<?php

declare(strict_types=1);

namespace App\DTOs;

final readonly class OrganizerPlanSummaryDTO
{
    public function __construct(
        public string $planSlug,
        public string $planName,
        public bool $isPaid,
        public ?int $maxTournaments,
        public int $activeTournamentsCount,
        public ?int $maxTeams,
        public ?int $maxStagesPerTournament,
        public ?int $maxRoundsPerTournament,
        public bool $allowAutoGenerate,
        public bool $allowBulkSeeding,
        public bool $allowCustomPointSystem,
        public bool $allowLiveScorer,
        public bool $allowWhiteLabelObs,
    ) {}

    /**
     * @return array<string, mixed>
     */
    public function toArray(): array
    {
        return [
            'plan_slug'                  => $this->planSlug,
            'plan_name'                  => $this->planName,
            'is_paid'                    => $this->isPaid,
            'max_tournaments'            => $this->maxTournaments,
            'active_tournaments_count'   => $this->activeTournamentsCount,
            'max_teams'                  => $this->maxTeams,
            'max_stages_per_tournament'  => $this->maxStagesPerTournament,
            'max_rounds_per_tournament'  => $this->maxRoundsPerTournament,
            'allow_auto_generate'        => $this->allowAutoGenerate,
            'allow_bulk_seeding'         => $this->allowBulkSeeding,
            'allow_custom_point_system'  => $this->allowCustomPointSystem,
            'allow_live_scorer'          => $this->allowLiveScorer,
            'allow_white_label_obs'      => $this->allowWhiteLabelObs,
        ];
    }
}

