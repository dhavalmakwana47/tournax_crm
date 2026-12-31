<?php

declare(strict_types=1);

namespace App\Repositories\Eloquent;

use App\Repositories\Contracts\PlayerLeaderboardRepositoryInterface;
use Illuminate\Database\Query\Builder;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

class PlayerLeaderboardRepository implements PlayerLeaderboardRepositoryInterface
{
    public function getTournamentStandings(int $tournamentId): Collection
    {
        $rows = $this->baseAggregateQuery()
            ->join('groups', 'groups.id', '=', 'matches.group_id')
            ->join('rounds', 'rounds.id', '=', 'groups.round_id')
            ->join('stages', 'stages.id', '=', 'rounds.stage_id')
            ->where('stages.tournament_id', $tournamentId)
            ->groupBy($this->baseGroupByColumns())
            ->get();

        return $this->rankRows($rows);
    }

    public function getStageStandingsByIds(array $stageIds): Collection
    {
        if ($stageIds === []) {
            return collect();
        }

        $rows = $this->baseAggregateQuery()
            ->join('groups', 'groups.id', '=', 'matches.group_id')
            ->join('rounds', 'rounds.id', '=', 'groups.round_id')
            ->addSelect('rounds.stage_id as scope_id')
            ->whereIn('rounds.stage_id', $stageIds)
            ->groupBy(array_merge(['rounds.stage_id'], $this->baseGroupByColumns()))
            ->get();

        return $this->rankGroupedRows($rows);
    }

    public function getRoundStandingsByIds(array $roundIds): Collection
    {
        if ($roundIds === []) {
            return collect();
        }

        $rows = $this->baseAggregateQuery()
            ->join('groups', 'groups.id', '=', 'matches.group_id')
            ->addSelect('groups.round_id as scope_id')
            ->whereIn('groups.round_id', $roundIds)
            ->groupBy(array_merge(['groups.round_id'], $this->baseGroupByColumns()))
            ->get();

        return $this->rankGroupedRows($rows);
    }

    public function getGroupStandingsByIds(array $groupIds): Collection
    {
        if ($groupIds === []) {
            return collect();
        }

        // Include host matches and Round-Robin multi-group matches linked via group_match,
        // scoped strictly to squads seeded into each lobby group.
        $hostRows = $this->baseAggregateQuery()
            ->join('group_team', function ($join): void {
                $join->on('group_team.group_id', '=', 'matches.group_id')
                    ->on('group_team.team_id', '=', 'player_results.team_id');
            })
            ->addSelect('matches.group_id as scope_id')
            ->whereIn('matches.group_id', $groupIds)
            ->groupBy(array_merge(['matches.group_id'], $this->baseGroupByColumns()))
            ->get();

        $linkedRows = $this->baseAggregateQuery()
            ->join('group_match', 'group_match.match_id', '=', 'matches.id')
            ->join('group_team', function ($join): void {
                $join->on('group_team.group_id', '=', 'group_match.group_id')
                    ->on('group_team.team_id', '=', 'player_results.team_id');
            })
            ->addSelect('group_match.group_id as scope_id')
            ->whereIn('group_match.group_id', $groupIds)
            ->whereColumn('group_match.group_id', '!=', 'matches.group_id')
            ->groupBy(array_merge(['group_match.group_id'], $this->baseGroupByColumns()))
            ->get();

        $merged = $this->mergeGroupRows($hostRows, $linkedRows);

        return $this->rankGroupedRows($merged);
    }

    public function getMatchStandingsByIds(array $matchIds): Collection
    {
        if ($matchIds === []) {
            return collect();
        }

        $rows = $this->baseAggregateQuery()
            ->addSelect('player_results.match_id as scope_id')
            ->whereIn('player_results.match_id', $matchIds)
            ->groupBy(array_merge(['player_results.match_id'], $this->baseGroupByColumns()))
            ->get();

        return $this->rankGroupedRows($rows);
    }

    private function baseAggregateQuery(): Builder
    {
        return DB::table('player_results')
            ->join('matches', 'matches.id', '=', 'player_results.match_id')
            ->join('players', 'players.id', '=', 'player_results.player_id')
            ->join('teams', 'teams.id', '=', 'player_results.team_id')
            ->select(
                'player_results.player_id',
                'players.name as player_name',
                'players.game_uid as player_uid',
                'players.role as player_role',
                'player_results.team_id',
                'teams.name as team_name',
                'teams.short_name as team_short_name',
                'teams.logo as team_logo',
                DB::raw('COUNT(DISTINCT player_results.match_id) as matches'),
                DB::raw('SUM(player_results.kills) as kills'),
                DB::raw('SUM(player_results.finishes) as finishes'),
                DB::raw('SUM(player_results.assists) as assists'),
                DB::raw('SUM(player_results.damage) as damage'),
                DB::raw('SUM(player_results.headshots) as headshots'),
                DB::raw('SUM(player_results.revives) as revives'),
                DB::raw('SUM(player_results.healing) as healing'),
                DB::raw('SUM(player_results.survival_time) as survival_time')
            );
    }

    /** @return list<string> */
    private function baseGroupByColumns(): array
    {
        return [
            'player_results.player_id',
            'players.name',
            'players.game_uid',
            'players.role',
            'player_results.team_id',
            'teams.name',
            'teams.short_name',
            'teams.logo',
        ];
    }

    /**
     * Combine host and Round-Robin linked group player aggregates without double-counting matches.
     *
     * @param Collection<int, object> $hostRows
     * @param Collection<int, object> $linkedRows
     * @return Collection<int, object>
     */
    private function mergeGroupRows(Collection $hostRows, Collection $linkedRows): Collection
    {
        $bucket = [];

        foreach ($hostRows->concat($linkedRows) as $row) {
            $key = "{$row->scope_id}:{$row->player_id}:{$row->team_id}";
            if (! isset($bucket[$key])) {
                $bucket[$key] = clone $row;
                continue;
            }

            $bucket[$key]->matches       = (int) $bucket[$key]->matches + (int) $row->matches;
            $bucket[$key]->kills         = (int) $bucket[$key]->kills + (int) $row->kills;
            $bucket[$key]->finishes      = (int) $bucket[$key]->finishes + (int) $row->finishes;
            $bucket[$key]->assists       = (int) $bucket[$key]->assists + (int) $row->assists;
            $bucket[$key]->damage        = (int) $bucket[$key]->damage + (int) $row->damage;
            $bucket[$key]->headshots     = (int) $bucket[$key]->headshots + (int) $row->headshots;
            $bucket[$key]->revives       = (int) $bucket[$key]->revives + (int) $row->revives;
            $bucket[$key]->healing       = (int) $bucket[$key]->healing + (int) $row->healing;
            $bucket[$key]->survival_time = (int) $bucket[$key]->survival_time + (int) $row->survival_time;
        }

        return collect(array_values($bucket));
    }

    /**
     * @param Collection<int, object> $rows
     * @return Collection<int, object>
     */
    private function rankGroupedRows(Collection $rows): Collection
    {
        $ranked = collect();

        foreach ($rows->groupBy('scope_id') as $group) {
            foreach ($this->rankRows($group) as $entry) {
                $ranked->push($entry);
            }
        }

        return $ranked;
    }

    /**
     * Standard esports MVP tie-breaker: Kills > Damage > Survival > Assists > Headshots > Revives > Fewer Matches.
     *
     * @param Collection<int, object> $rows
     * @return Collection<int, object>
     */
    private function rankRows(Collection $rows): Collection
    {
        $sorted = $rows->sort(static function (object $a, object $b): int {
            $comparisons = [
                (int) $b->kills <=> (int) $a->kills,
                (int) $b->damage <=> (int) $a->damage,
                (int) $b->survival_time <=> (int) $a->survival_time,
                (int) $b->assists <=> (int) $a->assists,
                (int) $b->headshots <=> (int) $a->headshots,
                (int) $b->revives <=> (int) $a->revives,
                (int) $a->matches <=> (int) $b->matches,
                strcmp((string) $a->player_name, (string) $b->player_name),
            ];

            foreach ($comparisons as $result) {
                if ($result !== 0) {
                    return $result;
                }
            }

            return 0;
        })->values();

        return $sorted->map(static function (object $row, int $index): object {
            $entry = clone $row;
            $entry->rank     = $index + 1;
            $entry->finishes = ((int) $row->finishes) > 0 ? (int) $row->finishes : (int) $row->kills;

            return $entry;
        });
    }
}

