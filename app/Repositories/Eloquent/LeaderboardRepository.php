<?php

declare(strict_types=1);

namespace App\Repositories\Eloquent;

use App\Models\GroupLeaderboard;
use App\Models\RoundLeaderboard;
use App\Models\StageLeaderboard;
use App\Models\TournamentLeaderboard;
use App\Repositories\Contracts\LeaderboardRepositoryInterface;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\DB;

class LeaderboardRepository implements LeaderboardRepositoryInterface
{
    public function recalculateGroup(int $groupId): void
    {
        // Include host matches and multi-group (round robin) matches linked via group_match.
        // Only count results for teams seeded into this lobby group.
        $results = DB::table('match_results')
            ->join('matches', 'matches.id', '=', 'match_results.match_id')
            ->join('group_team', function ($join) use ($groupId): void {
                $join->on('group_team.team_id', '=', 'match_results.team_id')
                    ->where('group_team.group_id', '=', $groupId);
            })
            ->select(
                'match_results.team_id',
                DB::raw('COUNT(DISTINCT match_results.match_id) as matches'),
                DB::raw('SUM(CASE WHEN match_results.rank = 1 THEN 1 ELSE 0 END) as wins'),
                DB::raw('SUM(match_results.kills) as kills'),
                DB::raw('SUM(match_results.kill_points) as kill_points'),
                DB::raw('SUM(match_results.placement_points) as placement_points'),
                DB::raw('SUM(match_results.total_points) as points')
            )
            ->where(function ($query) use ($groupId): void {
                $query->where('matches.group_id', $groupId)
                    ->orWhereExists(function ($sub) use ($groupId): void {
                        $sub->select(DB::raw(1))
                            ->from('group_match')
                            ->whereColumn('group_match.match_id', 'matches.id')
                            ->where('group_match.group_id', $groupId);
                    });
            })
            ->groupBy('match_results.team_id')
            ->get();

        $sorted = $this->sortResults($results);

        DB::transaction(function () use ($groupId, $sorted): void {
            GroupLeaderboard::where('group_id', $groupId)->delete();
            foreach ($sorted as $index => $row) {
                GroupLeaderboard::create([
                    'group_id'         => $groupId,
                    'team_id'          => $row->team_id,
                    'matches'          => (int) $row->matches,
                    'wins'             => (int) $row->wins,
                    'kills'            => (int) $row->kills,
                    'placement_points' => (int) $row->placement_points,
                    'points'           => (int) $row->points,
                    'rank'             => $index + 1,
                ]);
            }
        });
    }

    public function recalculateRound(int $roundId): void
    {
        $results = DB::table('match_results')
            ->join('matches', 'matches.id', '=', 'match_results.match_id')
            ->join('groups', 'groups.id', '=', 'matches.group_id')
            ->select(
                'match_results.team_id',
                DB::raw('COUNT(match_results.match_id) as matches'),
                DB::raw('SUM(CASE WHEN match_results.rank = 1 THEN 1 ELSE 0 END) as wins'),
                DB::raw('SUM(match_results.kills) as kills'),
                DB::raw('SUM(match_results.kill_points) as kill_points'),
                DB::raw('SUM(match_results.placement_points) as placement_points'),
                DB::raw('SUM(match_results.total_points) as points')
            )
            ->where('groups.round_id', $roundId)
            ->groupBy('match_results.team_id')
            ->get();

        $sorted = $this->sortResults($results);

        DB::transaction(function () use ($roundId, $sorted): void {
            RoundLeaderboard::where('round_id', $roundId)->delete();
            foreach ($sorted as $index => $row) {
                RoundLeaderboard::create([
                    'round_id'         => $roundId,
                    'team_id'          => $row->team_id,
                    'matches'          => (int) $row->matches,
                    'wins'             => (int) $row->wins,
                    'kills'            => (int) $row->kills,
                    'placement_points' => (int) $row->placement_points,
                    'points'           => (int) $row->points,
                    'rank'             => $index + 1,
                ]);
            }
        });
    }

    public function recalculateStage(int $stageId): void
    {
        $results = DB::table('match_results')
            ->join('matches', 'matches.id', '=', 'match_results.match_id')
            ->join('groups', 'groups.id', '=', 'matches.group_id')
            ->join('rounds', 'rounds.id', '=', 'groups.round_id')
            ->select(
                'match_results.team_id',
                DB::raw('COUNT(match_results.match_id) as matches'),
                DB::raw('SUM(CASE WHEN match_results.rank = 1 THEN 1 ELSE 0 END) as wins'),
                DB::raw('SUM(match_results.kills) as kills'),
                DB::raw('SUM(match_results.kill_points) as kill_points'),
                DB::raw('SUM(match_results.placement_points) as placement_points'),
                DB::raw('SUM(match_results.total_points) as points')
            )
            ->where('rounds.stage_id', $stageId)
            ->groupBy('match_results.team_id')
            ->get();

        $sorted = $this->sortResults($results);

        DB::transaction(function () use ($stageId, $sorted): void {
            StageLeaderboard::where('stage_id', $stageId)->delete();
            foreach ($sorted as $index => $row) {
                StageLeaderboard::create([
                    'stage_id'         => $stageId,
                    'team_id'          => $row->team_id,
                    'matches'          => (int) $row->matches,
                    'wins'             => (int) $row->wins,
                    'kills'            => (int) $row->kills,
                    'placement_points' => (int) $row->placement_points,
                    'points'           => (int) $row->points,
                    'rank'             => $index + 1,
                ]);
            }
        });
    }

    public function recalculateTournament(int $tournamentId): void
    {
        $results = DB::table('match_results')
            ->join('matches', 'matches.id', '=', 'match_results.match_id')
            ->join('groups', 'groups.id', '=', 'matches.group_id')
            ->join('rounds', 'rounds.id', '=', 'groups.round_id')
            ->join('stages', 'stages.id', '=', 'rounds.stage_id')
            ->select(
                'match_results.team_id',
                DB::raw('COUNT(match_results.match_id) as matches'),
                DB::raw('SUM(CASE WHEN match_results.rank = 1 THEN 1 ELSE 0 END) as wins'),
                DB::raw('SUM(match_results.kills) as kills'),
                DB::raw('SUM(match_results.kill_points) as kill_points'),
                DB::raw('SUM(match_results.placement_points) as placement_points'),
                DB::raw('SUM(match_results.total_points) as points')
            )
            ->where('stages.tournament_id', $tournamentId)
            ->groupBy('match_results.team_id')
            ->get();

        $sorted = $this->sortResults($results);

        DB::transaction(function () use ($tournamentId, $sorted): void {
            TournamentLeaderboard::where('tournament_id', $tournamentId)->delete();
            foreach ($sorted as $index => $row) {
                TournamentLeaderboard::create([
                    'tournament_id'    => $tournamentId,
                    'team_id'          => $row->team_id,
                    'matches'          => (int) $row->matches,
                    'wins'             => (int) $row->wins,
                    'kills'            => (int) $row->kills,
                    'placement_points' => (int) $row->placement_points,
                    'points'           => (int) $row->points,
                    'rank'             => $index + 1,
                ]);
            }
        });
    }

    public function getGroupStandings(int $groupId): Collection
    {
        return GroupLeaderboard::with('team')
            ->where('group_id', $groupId)
            ->orderBy('rank', 'asc')
            ->get();
    }

    public function getRoundStandings(int $roundId): Collection
    {
        return RoundLeaderboard::with('team')
            ->where('round_id', $roundId)
            ->orderBy('rank', 'asc')
            ->get();
    }

    public function getStageStandings(int $stageId): Collection
    {
        return StageLeaderboard::with('team')
            ->where('stage_id', $stageId)
            ->orderBy('rank', 'asc')
            ->get();
    }

    public function getStageStandingsByIds(array $stageIds): Collection
    {
        if ($stageIds === []) {
            return new Collection();
        }

        return StageLeaderboard::with('team')
            ->whereIn('stage_id', $stageIds)
            ->orderBy('rank', 'asc')
            ->get();
    }

    public function getRoundStandingsByIds(array $roundIds): Collection
    {
        if ($roundIds === []) {
            return new Collection();
        }

        return RoundLeaderboard::with('team')
            ->whereIn('round_id', $roundIds)
            ->orderBy('rank', 'asc')
            ->get();
    }

    public function getGroupStandingsByIds(array $groupIds): Collection
    {
        if ($groupIds === []) {
            return new Collection();
        }

        return GroupLeaderboard::with('team')
            ->whereIn('group_id', $groupIds)
            ->orderBy('rank', 'asc')
            ->get();
    }

    public function getTournamentStandings(int $tournamentId): Collection
    {
        return TournamentLeaderboard::with('team')
            ->where('tournament_id', $tournamentId)
            ->orderBy('rank', 'asc')
            ->get();
    }

    public function getMatchStandings(int $matchId): Collection
    {
        return \App\Models\MatchResult::with('team')
            ->where('match_id', $matchId)
            ->orderByDesc('total_points')
            ->orderByDesc('placement_points')
            ->orderByDesc('kill_points')
            ->orderByDesc('kills')
            ->orderBy('rank', 'asc')
            ->get();
    }

    /**
     * Sort helper based on Tie-breaker rules: Total Points > Placement Points > Kill Points > Kills > Wins
     */
    private function sortResults(\Illuminate\Support\Collection $results): \Illuminate\Support\Collection
    {
        return $results->sort(function ($a, $b) {
            if ((int) $a->points !== (int) $b->points) {
                return (int) $b->points <=> (int) $a->points;
            }
            if ((int) $a->placement_points !== (int) $b->placement_points) {
                return (int) $b->placement_points <=> (int) $a->placement_points;
            }
            $aKillPts = (int) ($a->kill_points ?? $a->kills ?? 0);
            $bKillPts = (int) ($b->kill_points ?? $b->kills ?? 0);
            if ($aKillPts !== $bKillPts) {
                return $bKillPts <=> $aKillPts;
            }
            if ((int) $a->kills !== (int) $b->kills) {
                return (int) $b->kills <=> (int) $a->kills;
            }

            return (int) $b->wins <=> (int) $a->wins;
        })->values();
    }
}
