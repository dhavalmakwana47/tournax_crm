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
use App\Repositories\Contracts\TournamentCompletionGuardRepositoryInterface;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\DB;

final class TournamentCompletionGuardRepository implements TournamentCompletionGuardRepositoryInterface
{
    public function getIncompleteStagesForTournament(int $tournamentId, int $sampleLimit = 3): array
    {
        $query = Stage::query()
            ->where('tournament_id', $tournamentId)
            ->where('status', '!=', StageStatus::Completed->value)
            ->orderBy('order')
            ->orderBy('id');

        return $this->summarize($query, $sampleLimit, 'Stage');
    }

    public function getIncompleteRoundsForStage(int $stageId, int $sampleLimit = 3): array
    {
        $query = Round::query()
            ->where('stage_id', $stageId)
            ->where('status', '!=', RoundStatus::Completed->value)
            ->orderBy('round_number')
            ->orderBy('id');

        return $this->summarize($query, $sampleLimit, 'Round');
    }

    public function getIncompleteGroupsForRound(int $roundId, int $sampleLimit = 3): array
    {
        $query = Group::query()
            ->where('round_id', $roundId)
            ->where('status', '!=', GroupStatus::Completed->value)
            ->orderBy('display_order')
            ->orderBy('id');

        return $this->summarize($query, $sampleLimit, 'Group');
    }

    public function getIncompleteMatchesForGroup(int $groupId, int $sampleLimit = 3): array
    {
        $query = GameMatch::query()
            ->whereNull('scrim_session_id')
            ->whereNotIn('status', [
                MatchStatus::Completed->value,
                MatchStatus::Cancelled->value,
            ])
            ->where(function (Builder $builder) use ($groupId): void {
                $builder->where('group_id', $groupId)
                    ->orWhereExists(function ($sub) use ($groupId): void {
                        $sub->select(DB::raw(1))
                            ->from('group_match')
                            ->whereColumn('group_match.match_id', 'matches.id')
                            ->where('group_match.group_id', $groupId);
                    });
            })
            ->orderBy('match_number')
            ->orderBy('id');

        $count = (clone $query)->count();
        if ($count === 0) {
            return ['count' => 0, 'names' => []];
        }

        $names = (clone $query)
            ->limit($sampleLimit)
            ->get(['id', 'match_number', 'name'])
            ->map(static fn (GameMatch $match): string => trim((string) $match->name) !== ''
                ? (string) $match->name
                : 'Match #'.$match->match_number)
            ->values()
            ->all();

        return [
            'count' => $count,
            'names' => $names,
        ];
    }

    /**
     * @param  Builder<*>  $query
     * @return array{count: int, names: list<string>}
     */
    private function summarize(Builder $query, int $sampleLimit, string $fallbackPrefix): array
    {
        $count = (clone $query)->count();
        if ($count === 0) {
            return ['count' => 0, 'names' => []];
        }

        $names = (clone $query)
            ->limit($sampleLimit)
            ->get(['id', 'name'])
            ->map(static fn ($item): string => trim((string) $item->name) !== ''
                ? (string) $item->name
                : "{$fallbackPrefix} #{$item->id}")
            ->values()
            ->all();

        return [
            'count' => $count,
            'names' => $names,
        ];
    }
}

