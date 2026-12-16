<?php

declare(strict_types=1);

namespace App\Repositories\Eloquent;

use App\Enums\MatchStatus;
use App\Models\GameMatch;
use App\Models\GroupLeaderboard;
use App\Models\MatchResultSubmission;
use App\Models\Player;
use App\Models\Team;
use App\Models\TournamentParticipationRequest;
use App\Models\TournamentTeam;
use App\Repositories\Contracts\PlayerMatchesRepositoryInterface;
use Illuminate\Support\Collection;

class PlayerMatchesRepository implements PlayerMatchesRepositoryInterface
{
    public function getTeamIdsForUser(int $userId): array
    {
        $fromPlayers = Player::query()
            ->where('user_id', $userId)
            ->pluck('team_id');

        $fromOwnership = Team::query()
            ->where('owner_id', $userId)
            ->orWhere('created_by', $userId)
            ->pluck('id');

        $fromApprovedRequests = TournamentParticipationRequest::query()
            ->where('user_id', $userId)
            ->whereNotNull('approved_team_id')
            ->pluck('approved_team_id');

        return $fromPlayers
            ->merge($fromOwnership)
            ->merge($fromApprovedRequests)
            ->filter()
            ->unique()
            ->map(fn ($id): int => (int) $id)
            ->values()
            ->all();
    }

    public function getMatchesForTeams(array $teamIds, int $limit = 60): Collection
    {
        if ($teamIds === []) {
            return collect();
        }

        return GameMatch::query()
            ->where('status', '!=', MatchStatus::Cancelled->value)
            ->whereHas('teams', fn ($query) => $query->whereIn('teams.id', $teamIds))
            ->with([
                'group:id,round_id,name,status',
                'group.round:id,stage_id,name,round_number,status',
                'group.round.stage:id,tournament_id,name,order,status',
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
                'results' => fn ($query) => $query
                    ->whereIn('team_id', $teamIds)
                    ->select('id', 'match_id', 'team_id', 'rank', 'placement_points', 'kill_points', 'bonus_points', 'penalty_points', 'total_points', 'kills', 'finishes'),
                'playerResults' => fn ($query) => $query
                    ->whereIn('team_id', $teamIds)
                    ->with('player:id,user_id,name,game_uid,role')
                    ->orderByDesc('kills')
                    ->orderByDesc('damage'),
                'submissions' => fn ($query) => $query
                    ->whereIn('team_id', $teamIds)
                    ->with([
                        'submittedBy:id,name,username',
                        'reviewer:id,name',
                    ])
                    ->orderByDesc('created_at'),
            ])
            ->withCount('teams')
            ->orderByRaw('CASE status WHEN ? THEN 0 WHEN ? THEN 1 ELSE 2 END ASC', [
                MatchStatus::Live->value,
                MatchStatus::Scheduled->value,
            ])
            ->orderByRaw('COALESCE(scheduled_at, started_at, ended_at, created_at) DESC')
            ->limit($limit)
            ->get();
    }

    public function getGroupStandingsForTeams(array $groupIds, array $teamIds): Collection
    {
        if ($groupIds === [] || $teamIds === []) {
            return collect();
        }

        return GroupLeaderboard::query()
            ->whereIn('group_id', $groupIds)
            ->whereIn('team_id', $teamIds)
            ->get(['group_id', 'team_id', 'matches', 'wins', 'kills', 'points', 'rank']);
    }

    public function getTournamentEntriesForTeams(array $tournamentIds, array $teamIds): Collection
    {
        if ($tournamentIds === [] || $teamIds === []) {
            return collect();
        }

        return TournamentTeam::query()
            ->whereIn('tournament_id', $tournamentIds)
            ->whereIn('team_id', $teamIds)
            ->get(['id', 'tournament_id', 'team_id', 'status']);
    }

    public function countLiveMatchesForUser(int $userId): int
    {
        $teamIds = $this->getTeamIdsForUser($userId);

        if ($teamIds === []) {
            return 0;
        }

        return GameMatch::query()
            ->where('status', MatchStatus::Live->value)
            ->whereHas('teams', fn ($query) => $query->whereIn('teams.id', $teamIds))
            ->count();
    }
}

