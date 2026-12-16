<?php

declare(strict_types=1);

namespace App\Repositories\Eloquent;

use App\Enums\MatchStatus;
use App\Enums\TournamentStatus;
use App\Enums\TournamentTeamStatus;
use App\Models\GameMatch;
use App\Models\MatchResult;
use App\Models\Player;
use App\Models\PlayerResult;
use App\Models\TournamentLeaderboard;
use App\Models\TournamentTeam;
use App\Repositories\Contracts\PlayerDashboardRepositoryInterface;
use Illuminate\Support\Collection;

class PlayerDashboardRepository implements PlayerDashboardRepositoryInterface
{
    public function getPlayerRosterEntries(int $userId): Collection
    {
        return Player::query()
            ->where('user_id', $userId)
            ->with([
                'team:id,name,short_name,country,logo',
                'team.players' => fn ($query) => $query
                    ->select('id', 'team_id', 'user_id', 'name', 'game_uid', 'role', 'status')
                    ->orderBy('role')
                    ->orderBy('id'),
            ])
            ->orderBy('id')
            ->get(['id', 'team_id', 'user_id', 'name', 'game_uid', 'role', 'status']);
    }

    public function getPlayerAggregateStats(array $playerIds, array $teamIds): array
    {
        if ($playerIds === []) {
            return [
                'matches_played' => 0,
                'total_kills' => 0,
                'total_damage' => 0,
                'avg_finish' => null,
            ];
        }

        $summary = PlayerResult::query()
            ->whereIn('player_id', $playerIds)
            ->selectRaw('COUNT(DISTINCT match_id) as matches_played')
            ->selectRaw('COALESCE(SUM(kills), 0) as total_kills')
            ->selectRaw('COALESCE(SUM(damage), 0) as total_damage')
            ->first();

        $matchesPlayed = (int) ($summary?->matches_played ?? 0);
        $avgFinish = null;

        if ($matchesPlayed > 0 && $teamIds !== []) {
            $playedMatchIds = PlayerResult::query()
                ->whereIn('player_id', $playerIds)
                ->distinct()
                ->pluck('match_id')
                ->all();

            $rawAvg = MatchResult::query()
                ->whereIn('team_id', $teamIds)
                ->whereIn('match_id', $playedMatchIds)
                ->whereNotNull('rank')
                ->avg('rank');

            if ($rawAvg !== null) {
                $avgFinish = round((float) $rawAvg, 1);
            }
        }

        return [
            'matches_played' => $matchesPlayed,
            'total_kills' => (int) ($summary?->total_kills ?? 0),
            'total_damage' => (int) ($summary?->total_damage ?? 0),
            'avg_finish' => $avgFinish,
        ];
    }

    public function getNextActionableMatch(array $teamIds): ?GameMatch
    {
        if ($teamIds === []) {
            return null;
        }

        return GameMatch::query()
            ->whereIn('status', [MatchStatus::Live->value, MatchStatus::Scheduled->value])
            ->whereHas('teams', fn ($query) => $query->whereIn('teams.id', $teamIds))
            ->with([
                'group:id,round_id,name',
                'group.round:id,stage_id,name,round_number',
                'group.round.stage:id,tournament_id,name',
                'group.round.stage.tournament:id,game_id,name,slug,status,mode',
                'group.round.stage.tournament.game:id,name,slug',
                'group.round.stage.tournament.settings:id,tournament_id,check_in_enabled',
                'scrimSession:id,scrim_series_id,slot_template_id,session_date,starts_at,status',
                'scrimSession.series:id,game_id,name,slug,mode,status',
                'scrimSession.series.game:id,name,slug',
                'scrimSession.slotTemplate:id,label,start_time,end_time',
                'teams' => fn ($query) => $query
                    ->whereIn('teams.id', $teamIds)
                    ->select('teams.id', 'teams.name', 'teams.short_name'),
            ])
            ->withCount('teams')
            ->orderByRaw('CASE WHEN status = ? THEN 0 ELSE 1 END ASC', [MatchStatus::Live->value])
            ->orderByRaw('COALESCE(scheduled_at, started_at, created_at) ASC')
            ->first();
    }

    public function countActiveTournamentsForTeams(array $teamIds): int
    {
        if ($teamIds === []) {
            return 0;
        }

        return (int) TournamentTeam::query()
            ->whereIn('team_id', $teamIds)
            ->where('status', '!=', TournamentTeamStatus::Rejected->value)
            ->whereHas('tournament', fn ($query) => $query->whereIn('status', [
                TournamentStatus::Published->value,
                TournamentStatus::Live->value,
            ]))
            ->distinct('tournament_id')
            ->count('tournament_id');
    }

    public function getJoinedTournaments(array $teamIds, int $limit = 8): Collection
    {
        if ($teamIds === []) {
            return collect();
        }

        return TournamentTeam::query()
            ->whereIn('team_id', $teamIds)
            ->where('status', '!=', TournamentTeamStatus::Rejected->value)
            ->whereHas('tournament', fn ($query) => $query->where('status', '!=', TournamentStatus::Draft->value))
            ->with([
                'tournament:id,game_id,name,slug,status,mode,start_date,end_date',
                'tournament.game:id,name,slug',
                'tournament.settings:id,tournament_id,check_in_enabled',
                'team:id,name,short_name',
            ])
            ->orderByDesc('registered_at')
            ->orderByDesc('id')
            ->limit($limit)
            ->get();
    }

    public function getTournamentStandingsForTeams(array $tournamentIds, array $teamIds): Collection
    {
        if ($tournamentIds === [] || $teamIds === []) {
            return collect();
        }

        return TournamentLeaderboard::query()
            ->whereIn('tournament_id', $tournamentIds)
            ->whereIn('team_id', $teamIds)
            ->get(['tournament_id', 'team_id', 'matches', 'wins', 'kills', 'points', 'rank']);
    }
}

