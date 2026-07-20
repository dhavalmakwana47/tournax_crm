<?php

declare(strict_types=1);

namespace App\Repositories\Eloquent;

use App\Models\GameMatch;
use App\Models\MatchResult;
use App\Models\PlayerResult;
use App\Enums\MatchStatus;
use App\Repositories\Contracts\MatchResultRepositoryInterface;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\DB;

class MatchResultRepository implements MatchResultRepositoryInterface
{
    public function saveResults(int $matchId, array $teamResults, array $playerResults): void
    {
        DB::transaction(function () use ($matchId, $teamResults, $playerResults): void {
            // Delete existing results
            MatchResult::where('match_id', $matchId)->delete();
            PlayerResult::where('match_id', $matchId)->delete();

            // Insert new team results
            foreach ($teamResults as $teamResult) {
                MatchResult::create($teamResult);
            }

            // Insert new player results
            foreach ($playerResults as $playerResult) {
                PlayerResult::create($playerResult);
            }

            // Update match status to completed
            GameMatch::where('id', $matchId)->update([
                'status'   => MatchStatus::Completed->value,
                'ended_at' => now(),
            ]);
        });
    }

    public function deleteResults(int $matchId): void
    {
        DB::transaction(function () use ($matchId): void {
            MatchResult::where('match_id', $matchId)->delete();
            PlayerResult::where('match_id', $matchId)->delete();

            // Revert match status to scheduled
            GameMatch::where('id', $matchId)->update([
                'status'   => MatchStatus::Scheduled->value,
                'ended_at' => null,
            ]);
        });
    }

    public function getResultsByMatch(int $matchId): Collection
    {
        return MatchResult::with(['team', 'match.playerResults.player'])
            ->where('match_id', $matchId)
            ->orderBy('rank', 'asc')
            ->get();
    }
}
