<?php

declare(strict_types=1);

namespace App\Services\Tournament;

use App\DTOs\OrganizerPlanSummaryDTO;
use App\Enums\StageType;

final class TournamentCopilotStageNormalizer
{
    public function __construct(
        private readonly TournamentCopilotValueNormalizer $values,
    ) {}

    /**
     * @param  list<string>  $warnings
     * @return list<array<string, mixed>>
     */
    public function normalize(mixed $rawStages, OrganizerPlanSummaryDTO $plan, array &$warnings): array
    {
        $incoming = is_array($rawStages) ? array_values(array_filter($rawStages, 'is_array')) : [];
        [$kept, $roundsSeen, $roundsKept] = $this->keepWithinPlan($incoming, $plan);

        if ($kept === []) {
            $warnings[] = 'No valid stages were returned. A single qualifier round was added.';
            $kept[] = $this->fallbackStage();
        }

        $this->warnOnClamps($plan, count($incoming), count($kept), $roundsSeen, $roundsKept, $warnings);

        return $kept;
    }

    /**
     * @param  list<array<string, mixed>>  $incoming
     * @return array{0: list<array<string, mixed>>, 1: int, 2: int}
     */
    private function keepWithinPlan(array $incoming, OrganizerPlanSummaryDTO $plan): array
    {
        $stageCap = $plan->maxStagesPerTournament ?? $this->values->limit('max_stages_fallback');
        $kept = [];
        $roundsKept = 0;
        $roundsSeen = 0;

        foreach ($incoming as $stage) {
            if (count($kept) >= $stageCap) {
                break;
            }
            $rounds = $this->roundsFor($stage['rounds'] ?? [], $plan->maxRoundsPerTournament, $roundsKept, $roundsSeen);
            if ($rounds === []) {
                continue;
            }
            $roundsKept += count($rounds);
            $kept[] = [
                'name' => $this->values->clip($stage['name'] ?? '', $this->values->limit('name'), 'Stage '.(count($kept) + 1)),
                'stage_type' => $this->values->enumOr($stage['stage_type'] ?? null, StageType::class, StageType::Qualifier->value),
                'order' => count($kept) + 1,
                'rounds' => $rounds,
            ];
        }

        return [$kept, $roundsSeen, $roundsKept];
    }

    /**
     * @return list<array<string, int|string>>
     */
    private function roundsFor(mixed $rawRounds, ?int $roundCap, int $alreadyKept, int &$roundsSeen): array
    {
        $incoming = is_array($rawRounds) ? array_values(array_filter($rawRounds, 'is_array')) : [];
        $roundsSeen += count($incoming);
        $kept = [];

        foreach ($incoming as $round) {
            if ($roundCap !== null && ($alreadyKept + count($kept)) >= $roundCap) {
                break;
            }
            $numberOfGroups = $this->values->boundedInt($round['number_of_groups'] ?? 1, 1, $this->values->limit('max_groups'));
            $groups = $this->groupsFor($round['groups'] ?? [], $numberOfGroups);
            $kept[] = [
                'name' => $this->values->clip($round['name'] ?? '', $this->values->limit('name'), 'Round '.(count($kept) + 1)),
                'round_number' => count($kept) + 1,
                'number_of_groups' => max($numberOfGroups, count($groups), 1),
                'matches_per_group' => $this->values->boundedInt($round['matches_per_group'] ?? 1, 1, $this->values->limit('max_matches_per_group')),
                'groups' => $groups,
            ];
        }

        return $kept;
    }

    /**
     * @return list<array{name: string, display_order: int}>
     */
    private function groupsFor(mixed $rawGroups, int $numberOfGroups): array
    {
        $incoming = is_array($rawGroups) ? array_values(array_filter($rawGroups, 'is_array')) : [];
        $kept = [];

        foreach ($incoming as $group) {
            if (count($kept) >= $numberOfGroups && $numberOfGroups > 0) {
                break;
            }
            $name = $this->values->clip($group['name'] ?? '', $this->values->limit('group_name'), '');
            if ($name === '') {
                continue;
            }
            $kept[] = [
                'name' => $name,
                'display_order' => count($kept) + 1,
            ];
        }

        return $kept;
    }

    /**
     * @param  list<string>  $warnings
     */
    private function warnOnClamps(
        OrganizerPlanSummaryDTO $plan,
        int $stagesSeen,
        int $stagesKept,
        int $roundsSeen,
        int $roundsKept,
        array &$warnings,
    ): void {
        if ($plan->maxStagesPerTournament !== null && $stagesSeen > $stagesKept) {
            $warnings[] = "Your {$plan->planName} plan allows {$plan->maxStagesPerTournament} stage(s) per tournament. Extra stages were removed.";
        }
        if ($plan->maxRoundsPerTournament !== null && $roundsSeen > $roundsKept) {
            $warnings[] = "Your {$plan->planName} plan allows {$plan->maxRoundsPerTournament} round(s) per tournament. Extra rounds were removed.";
        }
    }

    /**
     * @return array<string, mixed>
     */
    private function fallbackStage(): array
    {
        return [
            'name' => 'Group Stage',
            'stage_type' => StageType::Qualifier->value,
            'order' => 1,
            'rounds' => [[
                'name' => 'Round 1',
                'round_number' => 1,
                'number_of_groups' => 1,
                'matches_per_group' => 1,
            ]],
        ];
    }
}
