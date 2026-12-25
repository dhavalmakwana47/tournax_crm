<?php

declare(strict_types=1);

namespace App\Services\Tournament;

use App\Enums\GroupStatus;
use App\Enums\RoundStatus;
use App\Enums\StageStatus;
use App\Enums\TournamentStatus;
use App\Exceptions\IncompleteChildrenException;
use App\Models\Group;
use App\Models\Round;
use App\Models\Stage;
use App\Models\Tournament;
use App\Repositories\Contracts\TournamentCompletionGuardRepositoryInterface;
use BackedEnum;

/**
 * Enforces bottom-up completion order (Matches -> Group -> Round -> Stage -> Tournament).
 * Prevents marking any parent Completed while direct children remain incomplete.
 */
final class TournamentCompletionGuardService
{
    private const SAMPLE_LIMIT = 3;

    public function __construct(
        private readonly TournamentCompletionGuardRepositoryInterface $repository,
    ) {}

    public function assertCanCompleteTournament(Tournament $tournament, mixed $nextStatus): void
    {
        if (! $this->isCompleted($nextStatus, TournamentStatus::Completed)) {
            return;
        }

        $summary = $this->repository->getIncompleteStagesForTournament((int) $tournament->id, self::SAMPLE_LIMIT);
        $this->throwIfIncomplete('Tournament', (string) $tournament->name, 'stage', 'stages', $summary);
    }

    public function assertCanCompleteStage(Stage $stage, mixed $nextStatus): void
    {
        if (! $this->isCompleted($nextStatus, StageStatus::Completed)) {
            return;
        }

        $summary = $this->repository->getIncompleteRoundsForStage((int) $stage->id, self::SAMPLE_LIMIT);
        $this->throwIfIncomplete('Stage', (string) $stage->name, 'round', 'rounds', $summary);
    }

    public function assertCanCompleteRound(Round $round, mixed $nextStatus): void
    {
        if (! $this->isCompleted($nextStatus, RoundStatus::Completed)) {
            return;
        }

        $summary = $this->repository->getIncompleteGroupsForRound((int) $round->id, self::SAMPLE_LIMIT);
        $this->throwIfIncomplete('Round', (string) $round->name, 'group', 'groups', $summary);
    }

    public function assertCanCompleteGroup(Group $group, mixed $nextStatus): void
    {
        if (! $this->isCompleted($nextStatus, GroupStatus::Completed)) {
            return;
        }

        $summary = $this->repository->getIncompleteMatchesForGroup((int) $group->id, self::SAMPLE_LIMIT);
        $this->throwIfIncomplete('Group', (string) $group->name, 'match', 'matches', $summary);
    }

    /**
     * @param  array{count: int, names: list<string>}  $summary
     */
    private function throwIfIncomplete(
        string $parentType,
        string $parentName,
        string $childSingular,
        string $childPlural,
        array $summary,
    ): void {
        $count = $summary['count'];
        if ($count === 0) {
            return;
        }

        $names     = $summary['names'];
        $childWord = $count === 1 ? $childSingular : $childPlural;
        $verb      = $count === 1 ? 'is' : 'are';
        $remaining = $count - count($names);

        $preview = implode(', ', $names);
        if ($remaining > 0) {
            $preview .= " and {$remaining} more";
        }

        $suffix = $childSingular === 'match'
            ? 'Please mark them as Completed or Cancelled first.'
            : "Please mark all {$childPlural} as Completed first.";

        $message = "Cannot mark {$parentType} '{$parentName}' as Completed: {$count} {$childWord} {$verb} still incomplete ({$preview}). {$suffix}";

        throw new IncompleteChildrenException(
            message: $message,
            parentType: strtolower($parentType),
            childType: $childSingular,
            incompleteCount: $count,
            incompleteNames: $names,
        );
    }

    private function isCompleted(mixed $status, BackedEnum $expected): bool
    {
        return $status === $expected || $status === $expected->value;
    }
}

