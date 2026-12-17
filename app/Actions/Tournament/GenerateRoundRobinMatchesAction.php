<?php

declare(strict_types=1);

namespace App\Actions\Tournament;

use App\DTOs\CreateMatchDTO;
use App\Enums\MatchStatus;
use App\Enums\MatchType;
use App\Exceptions\GroupException;
use App\Models\Group;
use App\Models\Round;
use App\Repositories\Contracts\MatchRepositoryInterface;
use DateTimeImmutable;
use Illuminate\Support\Facades\DB;

class GenerateRoundRobinMatchesAction
{
    public function __construct(
        private readonly MatchRepositoryInterface $matchRepository,
        private readonly EnsureGroupPointSystemAction $ensurePointSystemAction,
    ) {}

    /**
     * Create a single match hosted under one lobby group and slot unique teams
     * from all selected groups in the round (for lineup + results).
     *
     * @param  list<int>  $groupIds
     * @return array{created: int, tournament_id: int, team_count: int, slotted: int}
     */
    public function handle(
        int $roundId,
        array $groupIds,
        ?int $hostGroupId = null,
        ?string $map = null,
        ?\DateTimeInterface $scheduledAt = null,
    ): array {
        $round = Round::query()->with('stage.tournament')->findOrFail($roundId);
        $groupIds = array_values(array_unique(array_map('intval', $groupIds)));
        $hostGroupId = $hostGroupId ?: ($groupIds[0] ?? 0);

        $groups = Group::query()
            ->with(['teams:id,name,short_name'])
            ->where('round_id', $roundId)
            ->whereIn('id', $groupIds)
            ->orderBy('display_order')
            ->get();

        if ($groups->count() !== count($groupIds)) {
            throw new GroupException('All selected groups must belong to the chosen round.', 400);
        }

        $hostGroup = $groups->firstWhere('id', $hostGroupId) ?? $groups->first();
        if ($hostGroup === null) {
            throw new GroupException('No lobby groups selected for round robin.', 400);
        }

        $teams = [];
        foreach ($groups as $group) {
            foreach ($group->teams->sortBy(fn ($t) => $t->pivot?->seed ?? PHP_INT_MAX) as $team) {
                $teams[(int) $team->id] = $team;
            }
        }

        $teamList = array_values($teams);
        $teamCount = count($teamList);

        if ($teamCount < 1) {
            throw new GroupException('Seed at least one team across the selected groups before creating the match.', 400);
        }

        $groupLabel = $groups->pluck('name')->implode('+');
        $matchName = 'RR: '.$groupLabel;
        if (strlen($matchName) > 120) {
            $matchName = 'RR Match';
        }

        $slotted = 0;

        DB::transaction(function () use (
            $hostGroup,
            $groupIds,
            $teamList,
            $matchName,
            $map,
            $scheduledAt,
            &$slotted,
        ): void {
            $this->ensurePointSystemAction->handle($hostGroup);
            $matchNumber = $this->matchRepository->nextMatchNumber((int) $hostGroup->id);

            $match = $this->matchRepository->create(new CreateMatchDTO(
                groupId: (int) $hostGroup->id,
                matchNumber: $matchNumber,
                name: $matchName,
                map: $map,
                scheduledAt: $scheduledAt !== null
                    ? DateTimeImmutable::createFromInterface($scheduledAt)
                    : null,
                status: MatchStatus::Scheduled,
                matchType: MatchType::RoundRobin,
            ));

            $match->syncLinkedGroups($groupIds, (int) $hostGroup->id);

            foreach ($teamList as $index => $team) {
                $this->matchRepository->addTeam($match, (int) $team->id, $index + 1, null);
                $slotted++;
            }
        });

        return [
            'created' => 1,
            'tournament_id' => (int) $round->stage->tournament_id,
            'team_count' => $teamCount,
            'slotted' => $slotted,
        ];
    }
}
