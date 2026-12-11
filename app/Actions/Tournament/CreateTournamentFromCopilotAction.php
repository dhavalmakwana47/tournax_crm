<?php

declare(strict_types=1);

namespace App\Actions\Tournament;

use App\DTOs\CreateGroupDTO;
use App\DTOs\CreateRoundDTO;
use App\DTOs\CreateStageDTO;
use App\DTOs\CreateTournamentDTO;
use App\DTOs\Tournament\TournamentCopilotBlueprintDTO;
use App\Models\Round;
use App\Models\Stage;
use App\Models\Tournament;
use App\Services\PlanQuotaService;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

class CreateTournamentFromCopilotAction
{
    public function __construct(
        private readonly CreateTournamentAction $createTournament,
        private readonly CreateStageAction $createStage,
        private readonly CreateRoundAction $createRound,
        private readonly CreateGroupAction $createGroup,
        private readonly SaveWebPointSystemAction $savePointSystem,
        private readonly SeedTournamentCopilotRosterAction $seedRoster,
        private readonly PlanQuotaService $planQuotaService,
    ) {}

    public function handle(CreateTournamentDTO $dto, TournamentCopilotBlueprintDTO $blueprint): Tournament
    {
        return DB::transaction(function () use ($dto, $blueprint): Tournament {
            $tournament = $this->createTournament->handle($dto);
            $roundsByKey = $this->applyStructure($tournament, $blueprint);
            $this->seedRoster->handle($tournament, $blueprint, $roundsByKey);

            return $tournament;
        });
    }

    /**
     * @return Collection<string, Round>
     */
    private function applyStructure(Tournament $tournament, TournamentCopilotBlueprintDTO $blueprint): Collection
    {
        $plan = $this->planQuotaService->getOrganizerPlanSummary((int) $tournament->created_by);
        $stageLimit = $plan->maxStagesPerTournament;
        $roundLimit = $plan->maxRoundsPerTournament;
        $roundsUsed = 0;
        $roundsByKey = collect();

        foreach (array_values($blueprint->stages) as $index => $stage) {
            if (! is_array($stage) || ($stageLimit !== null && $index >= $stageLimit)) {
                break;
            }

            $created = $this->createStage->handle(CreateStageDTO::fromArray([
                'name' => (string) ($stage['name'] ?? 'Stage '.($index + 1)),
                'stage_type' => (string) ($stage['stage_type'] ?? 'qualifier'),
                'order' => $index + 1,
            ], (int) $tournament->id), $tournament);

            $roundsUsed = $this->applyRounds(
                $created,
                is_array($stage['rounds'] ?? null) ? $stage['rounds'] : [],
                $blueprint,
                $plan->allowCustomPointSystem,
                $roundLimit,
                $roundsUsed,
                $roundsByKey,
            );
        }

        return $roundsByKey;
    }

    /**
     * @param  list<mixed>  $rounds
     * @param  Collection<string, Round>  $roundsByKey
     */
    private function applyRounds(
        Stage $stage,
        array $rounds,
        TournamentCopilotBlueprintDTO $blueprint,
        bool $allowCustomPoints,
        ?int $roundLimit,
        int $roundsUsed,
        Collection $roundsByKey,
    ): int {
        foreach (array_values($rounds) as $offset => $round) {
            if (! is_array($round) || ($roundLimit !== null && $roundsUsed >= $roundLimit)) {
                break;
            }

            $created = $this->createRound->handle(CreateRoundDTO::fromArray([
                'name' => (string) ($round['name'] ?? 'Round '.($offset + 1)),
                'round_number' => $offset + 1,
                'number_of_groups' => max(1, (int) ($round['number_of_groups'] ?? 1)),
            ], (int) $stage->id), $stage);

            $this->createGroups(
                $created,
                (int) $created->number_of_groups,
                is_array($round['groups'] ?? null) ? $round['groups'] : [],
            );
            $this->applyPointSystem($created, $blueprint, $allowCustomPoints);
            $roundsByKey->put(((int) $stage->order).':'.((int) $created->round_number), $created);
            $roundsUsed++;
        }

        return $roundsUsed;
    }

    /**
     * @param  list<mixed>  $namedGroups
     */
    private function createGroups(Round $round, int $groupCount, array $namedGroups = []): void
    {
        $names = [];
        foreach ($namedGroups as $group) {
            if (! is_array($group)) {
                continue;
            }
            $name = trim((string) ($group['name'] ?? ''));
            if ($name === '') {
                continue;
            }
            $names[] = $name;
        }

        $total = max(1, $groupCount, count($names));
        for ($index = 1; $index <= $total; $index++) {
            $this->createGroup->handle(CreateGroupDTO::fromArray([
                'name' => $names[$index - 1] ?? $this->groupName($index),
                'display_order' => $index,
            ], (int) $round->id), $round);
        }
    }

    private function applyPointSystem(Round $round, TournamentCopilotBlueprintDTO $blueprint, bool $allowCustomPoints): void
    {
        $rules = $blueprint->placementRules();
        if (! $allowCustomPoints || $blueprint->pointSystem === null || $rules === []) {
            return;
        }

        $this->savePointSystem->handle([
            'round_id' => (int) $round->id,
            'name' => (string) ($blueprint->pointSystem['name'] ?? 'Custom Battle Royale'),
            'kill_point' => (float) ($blueprint->pointSystem['kill_point'] ?? 1),
            'description' => 'Generated by AI Setup Copilot',
            'rules' => $rules,
        ]);
    }

    private function groupName(int $index): string
    {
        if ($index >= 1 && $index <= 26) {
            return 'Group '.chr(64 + $index);
        }

        return 'Group '.$index;
    }
}
