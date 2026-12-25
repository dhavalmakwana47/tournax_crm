<?php

declare(strict_types=1);

namespace App\Repositories\Eloquent;

use App\Enums\GroupStatus;
use App\Enums\MatchStatus;
use App\Enums\RoundStatus;
use App\Enums\StageStatus;
use App\Models\GameMatch;
use App\Models\Group;
use App\Models\Round;
use App\Models\Stage;
use BackedEnum;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\DB;

/**
 * Cascades Completed status from a tournament hierarchy parent down to its
 * non-completed descendants (Tournament -> Stage -> Round -> Group -> Match).
 * Cancelled matches and existing ended_at timestamps are preserved.
 */
final class TournamentHierarchyCompletion
{
    public static function matchesStatus(mixed $status, BackedEnum $expected): bool
    {
        return $status === $expected || $status === $expected->value;
    }

    public function completeTournamentChildren(int $tournamentId): void
    {
        $stageIds = Stage::query()
            ->where('tournament_id', $tournamentId)
            ->pluck('id')
            ->all();

        if ($stageIds === []) {
            return;
        }

        Stage::query()
            ->whereIn('id', $stageIds)
            ->where('status', '!=', StageStatus::Completed->value)
            ->update([
                'status'     => StageStatus::Completed->value,
                'updated_at' => now(),
            ]);

        $this->completeRoundTreesForStages($stageIds);
    }

    public function completeStageChildren(int $stageId): void
    {
        $this->completeRoundTreesForStages([$stageId]);
    }

    public function completeRoundChildren(int $roundId): void
    {
        $this->completeGroupTreesForRounds([$roundId]);
    }

    public function completeGroupChildren(int $groupId): void
    {
        $this->completeMatchesForGroups([$groupId]);
    }

    /**
     * @param  array<int, int|string>  $stageIds
     */
    private function completeRoundTreesForStages(array $stageIds): void
    {
        $ids = $this->normalizeIds($stageIds);
        if ($ids === []) {
            return;
        }

        $roundIds = Round::query()
            ->whereIn('stage_id', $ids)
            ->pluck('id')
            ->all();

        if ($roundIds === []) {
            return;
        }

        Round::query()
            ->whereIn('id', $roundIds)
            ->where('status', '!=', RoundStatus::Completed->value)
            ->update([
                'status'     => RoundStatus::Completed->value,
                'updated_at' => now(),
            ]);

        $this->completeGroupTreesForRounds($roundIds);
    }

    /**
     * @param  array<int, int|string>  $roundIds
     */
    private function completeGroupTreesForRounds(array $roundIds): void
    {
        $ids = $this->normalizeIds($roundIds);
        if ($ids === []) {
            return;
        }

        $groupIds = Group::query()
            ->whereIn('round_id', $ids)
            ->pluck('id')
            ->all();

        if ($groupIds === []) {
            return;
        }

        Group::query()
            ->whereIn('id', $groupIds)
            ->where('status', '!=', GroupStatus::Completed->value)
            ->update([
                'status'     => GroupStatus::Completed->value,
                'updated_at' => now(),
            ]);

        $this->completeMatchesForGroups($groupIds);
    }

    /**
     * @param  array<int, int|string>  $groupIds
     */
    private function completeMatchesForGroups(array $groupIds): void
    {
        $ids = $this->normalizeIds($groupIds);
        if ($ids === []) {
            return;
        }

        $now  = now();
        $base = $this->eligibleMatchesQuery($ids);

        (clone $base)->whereNull('ended_at')->update([
            'status'     => MatchStatus::Completed->value,
            'ended_at'   => $now,
            'updated_at' => $now,
        ]);

        (clone $base)->whereNotNull('ended_at')->update([
            'status'     => MatchStatus::Completed->value,
            'updated_at' => $now,
        ]);
    }

    /**
     * Matches belonging to the completed groups that are not already completed
     * or cancelled, excluding scrim matches and multi-group matches that still
     * have an incomplete linked group.
     *
     * @param  list<int>  $groupIds
     */
    private function eligibleMatchesQuery(array $groupIds): Builder
    {
        return GameMatch::query()
            ->whereNull('scrim_session_id')
            ->whereNotIn('status', [
                MatchStatus::Completed->value,
                MatchStatus::Cancelled->value,
            ])
            ->where(function (Builder $query) use ($groupIds): void {
                $query->whereIn('group_id', $groupIds)
                    ->orWhereExists(function ($sub) use ($groupIds): void {
                        $sub->select(DB::raw(1))
                            ->from('group_match')
                            ->whereColumn('group_match.match_id', 'matches.id')
                            ->whereIn('group_match.group_id', $groupIds);
                    });
            })
            ->whereNotExists(function ($sub): void {
                $sub->select(DB::raw(1))
                    ->from('group_match')
                    ->join('groups', 'groups.id', '=', 'group_match.group_id')
                    ->whereColumn('group_match.match_id', 'matches.id')
                    ->where('groups.status', '!=', GroupStatus::Completed->value);
            });
    }

    /**
     * @param  array<int, int|string>  $rawIds
     * @return list<int>
     */
    private function normalizeIds(array $rawIds): array
    {
        return array_values(array_unique(array_filter(
            array_map('intval', $rawIds),
            static fn (int $id): bool => $id > 0,
        )));
    }
}

