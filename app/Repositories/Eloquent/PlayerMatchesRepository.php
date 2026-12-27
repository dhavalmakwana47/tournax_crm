<?php

declare(strict_types=1);

namespace App\Repositories\Eloquent;

use App\Enums\MatchStatus;
use App\Enums\MatchSubmissionStatus;
use App\Enums\MatchSubmissionType;
use App\Enums\TournamentStatus;
use App\Enums\TournamentTeamStatus;
use App\Models\Game;
use App\Models\GameMatch;
use App\Models\GroupLeaderboard;
use App\Models\Player;
use App\Models\Team;
use App\Models\TournamentParticipationRequest;
use App\Models\TournamentTeam;
use App\Repositories\Contracts\PlayerMatchesRepositoryInterface;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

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

        return $this->matchesQueryForTeams($teamIds)
            ->limit($limit)
            ->get();
    }

    public function getMatchesForTeamsBetween(array $teamIds, string $fromDate, string $toDate): Collection
    {
        if ($teamIds === []) {
            return collect();
        }

        $from = $fromDate.' 00:00:00';
        $to = $toDate.' 23:59:59';

        return $this->matchesQueryForTeams($teamIds)
            ->where(function (Builder $q) use ($from, $to): void {
                $q->whereBetween('scheduled_at', [$from, $to])
                    ->orWhereBetween('started_at', [$from, $to])
                    ->orWhereBetween('ended_at', [$from, $to])
                    ->orWhereHas(
                        'scrimSession',
                        static fn (Builder $sq) => $sq->whereBetween('starts_at', [$from, $to])
                    );
            })
            ->get();
    }

    public function paginateUnscheduledMatchesForTeams(
        array $teamIds,
        int $page = 1,
        int $perPage = 10,
    ): LengthAwarePaginator {
        if ($teamIds === []) {
            return new \Illuminate\Pagination\LengthAwarePaginator([], 0, $perPage, $page);
        }

        return $this->matchesQueryForTeams($teamIds)
            ->whereNull('scheduled_at')
            ->whereNull('started_at')
            ->whereNull('ended_at')
            ->where(function (Builder $q): void {
                $q->whereNull('scrim_session_id')
                    ->orWhereHas('scrimSession', static fn (Builder $sq) => $sq->whereNull('starts_at'));
            })
            ->paginate(max(1, min(50, $perPage)), ['*'], 'tbd_page', max(1, $page))
            ->withQueryString();
    }

    public function paginateMatchesForTeams(
        array $teamIds,
        string $status = 'all',
        string $search = '',
        int $page = 1,
        int $perPage = 10,
        ?int $focusedMatchId = null,
        string $type = 'all',
        ?int $gameId = null,
        string $action = 'all',
        ?int $tournamentId = null,
    ): LengthAwarePaginator {
        if ($teamIds === []) {
            return new \Illuminate\Pagination\LengthAwarePaginator([], 0, $perPage, $page);
        }

        $query = $this->matchesQueryForTeams($teamIds);

        if ($focusedMatchId !== null && $focusedMatchId > 0) {
            $query->whereKey($focusedMatchId);
        } else {
            $this->applyStatusFilter($query, $status);
            $this->applyTypeFilter($query, $type);
            $this->applyGameFilter($query, $gameId);
            $this->applyTournamentFilter($query, $tournamentId);
            $this->applyActionFilter($query, $action, $teamIds);
            $this->applySearchFilter($query, $search);
        }

        return $query
            ->paginate(max(1, min(50, $perPage)), ['*'], 'page', max(1, $page))
            ->withQueryString();
    }

    public function countMatchesByStatusForTeams(
        array $teamIds,
        string $type = 'all',
        ?int $gameId = null,
        string $action = 'all',
        string $search = '',
        ?int $tournamentId = null,
    ): array {
        if ($teamIds === []) {
            return ['live' => 0, 'upcoming' => 0, 'completed' => 0, 'total' => 0];
        }

        $query = GameMatch::query()
            ->where('status', '!=', MatchStatus::Cancelled->value)
            ->whereHas('teams', fn ($q) => $q->whereIn('teams.id', $teamIds));

        $this->applyTypeFilter($query, $type);
        $this->applyGameFilter($query, $gameId);
        $this->applyTournamentFilter($query, $tournamentId);
        $this->applyActionFilter($query, $action, $teamIds);
        $this->applySearchFilter($query, $search);

        $rows = (clone $query)
            ->selectRaw('status, COUNT(*) as aggregate')
            ->groupBy('status')
            ->pluck('aggregate', 'status');

        $live = (int) ($rows[MatchStatus::Live->value] ?? 0);
        $upcoming = (int) ($rows[MatchStatus::Scheduled->value] ?? 0);
        $completed = (int) ($rows[MatchStatus::Completed->value] ?? 0);

        return [
            'live' => $live,
            'upcoming' => $upcoming,
            'completed' => $completed,
            'total' => $live + $upcoming + $completed,
        ];
    }

    public function getGameOptionsForTeams(array $teamIds): array
    {
        if ($teamIds === []) {
            return [];
        }

        $tournamentGameIds = DB::table('matches')
            ->join('match_team', 'match_team.match_id', '=', 'matches.id')
            ->join('groups', 'groups.id', '=', 'matches.group_id')
            ->join('rounds', 'rounds.id', '=', 'groups.round_id')
            ->join('stages', 'stages.id', '=', 'rounds.stage_id')
            ->join('tournaments', 'tournaments.id', '=', 'stages.tournament_id')
            ->whereIn('match_team.team_id', $teamIds)
            ->where('matches.status', '!=', MatchStatus::Cancelled->value)
            ->whereNotNull('tournaments.game_id')
            ->distinct()
            ->pluck('tournaments.game_id');

        $scrimGameIds = DB::table('matches')
            ->join('match_team', 'match_team.match_id', '=', 'matches.id')
            ->join('scrim_sessions', 'scrim_sessions.id', '=', 'matches.scrim_session_id')
            ->join('scrim_series', 'scrim_series.id', '=', 'scrim_sessions.scrim_series_id')
            ->whereIn('match_team.team_id', $teamIds)
            ->where('matches.status', '!=', MatchStatus::Cancelled->value)
            ->whereNotNull('scrim_series.game_id')
            ->distinct()
            ->pluck('scrim_series.game_id');

        $gameIds = $tournamentGameIds->merge($scrimGameIds)->unique()->filter()->values()->all();

        if ($gameIds === []) {
            return [];
        }

        return Game::query()
            ->whereIn('id', $gameIds)
            ->orderBy('name')
            ->get(['id', 'name'])
            ->map(static fn (Game $game): array => [
                'id' => (int) $game->id,
                'name' => (string) $game->name,
            ])
            ->values()
            ->all();
    }

    /**
     * @param  array<int, int>  $teamIds
     */
    private function matchesQueryForTeams(array $teamIds): Builder
    {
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
            ->orderByRaw('COALESCE(scheduled_at, started_at, ended_at, created_at) DESC');
    }

    private function applyStatusFilter(Builder $query, string $status): void
    {
        $status = strtolower(trim($status));

        match ($status) {
            'live' => $query->where('status', MatchStatus::Live->value),
            'upcoming' => $query->where('status', MatchStatus::Scheduled->value),
            'completed' => $query->where('status', MatchStatus::Completed->value),
            default => null,
        };
    }

    private function applyTypeFilter(Builder $query, string $type): void
    {
        $type = strtolower(trim($type));

        match ($type) {
            'tournament' => $query->whereNotNull('group_id')->whereNull('scrim_session_id'),
            'scrim' => $query->whereNotNull('scrim_session_id'),
            default => null,
        };
    }

    private function applyGameFilter(Builder $query, ?int $gameId): void
    {
        if ($gameId === null || $gameId <= 0) {
            return;
        }

        $query->where(function (Builder $q) use ($gameId): void {
            $q->whereHas(
                'group.round.stage.tournament',
                static fn (Builder $tq) => $tq->where('game_id', $gameId)
            )->orWhereHas(
                'scrimSession.series',
                static fn (Builder $sq) => $sq->where('game_id', $gameId)
            );
        });
    }

    private function applyTournamentFilter(Builder $query, ?int $tournamentId): void
    {
        if ($tournamentId === null || $tournamentId <= 0) {
            return;
        }

        $query->whereHas(
            'group.round.stage',
            static fn (Builder $sq) => $sq->where('tournament_id', $tournamentId)
        );
    }

    /**
     * @param  array<int, int>  $teamIds
     */
    private function applyActionFilter(Builder $query, string $action, array $teamIds): void
    {
        $action = strtolower(trim($action));

        match ($action) {
            'check_in' => $this->applyNeedsCheckInFilter($query, $teamIds),
            'room_ready' => $this->applyRoomReadyFilter($query, $teamIds),
            'proof' => $this->applyCanSubmitProofFilter($query),
            'dispute' => $this->applyPendingDisputeFilter($query, $teamIds),
            default => null,
        };
    }

    /**
     * @param  array<int, int>  $teamIds
     */
    private function applyNeedsCheckInFilter(Builder $query, array $teamIds): void
    {
        $query
            ->whereIn('status', [MatchStatus::Live->value, MatchStatus::Scheduled->value])
            ->whereHas('group.round.stage.tournament', function (Builder $tq) use ($teamIds): void {
                $tq->whereIn('status', [
                    TournamentStatus::Published->value,
                    TournamentStatus::Live->value,
                ])
                    ->whereHas('settings', static fn (Builder $s) => $s->where('check_in_enabled', true))
                    ->whereHas('tournamentTeams', function (Builder $entry) use ($teamIds): void {
                        $entry->whereIn('team_id', $teamIds)
                            ->whereNotIn('status', [
                                TournamentTeamStatus::CheckedIn->value,
                                TournamentTeamStatus::Rejected->value,
                            ]);
                    });
            });
    }

    /**
     * @param  array<int, int>  $teamIds
     */
    private function applyRoomReadyFilter(Builder $query, array $teamIds): void
    {
        $query
            ->whereNotNull('room_published_at')
            ->where('room_id', '!=', '')
            ->where(function (Builder $q) use ($teamIds): void {
                // Scrims: room published = viewable (no tournament check-in gate)
                $q->whereNotNull('scrim_session_id')
                    // Tournaments without check-in
                    ->orWhere(function (Builder $inner): void {
                        $inner->whereNotNull('group_id')
                            ->where(function (Builder $settingsQ): void {
                                $settingsQ->whereDoesntHave('group.round.stage.tournament.settings')
                                    ->orWhereHas(
                                        'group.round.stage.tournament.settings',
                                        static fn (Builder $s) => $s->where('check_in_enabled', false)
                                    );
                            });
                    })
                    // Tournaments with check-in already done
                    ->orWhereHas('group.round.stage.tournament.tournamentTeams', function (Builder $entry) use ($teamIds): void {
                        $entry->whereIn('team_id', $teamIds)
                            ->where('status', TournamentTeamStatus::CheckedIn->value);
                    });
            });
    }

    private function applyCanSubmitProofFilter(Builder $query): void
    {
        $query->where(function (Builder $q): void {
            $q->whereIn('status', [MatchStatus::Live->value, MatchStatus::Completed->value])
                ->orWhere(function (Builder $scheduled): void {
                    $scheduled->where('status', MatchStatus::Scheduled->value)
                        ->where(function (Builder $time): void {
                            $time->whereNull('scheduled_at')
                                ->orWhere('scheduled_at', '<=', now());
                        });
                });
        })
            ->where(function (Builder $q): void {
                $q->whereNotNull('scrim_session_id')
                    ->orWhere(function (Builder $tournament): void {
                        $tournament->whereNotNull('group_id')
                            ->whereHas('group', static fn (Builder $g) => $g->where('status', '!=', 'completed'))
                            ->whereHas('group.round', static fn (Builder $r) => $r->where('status', '!=', 'completed'))
                            ->whereHas('group.round.stage', static fn (Builder $s) => $s->where('status', '!=', 'completed'))
                            ->whereHas(
                                'group.round.stage.tournament',
                                static fn (Builder $t) => $t->where('status', '!=', TournamentStatus::Completed->value)
                            );
                    });
            });
    }

    /**
     * @param  array<int, int>  $teamIds
     */
    private function applyPendingDisputeFilter(Builder $query, array $teamIds): void
    {
        $query->whereHas('submissions', function (Builder $sq) use ($teamIds): void {
            $sq->whereIn('team_id', $teamIds)
                ->where('type', MatchSubmissionType::Dispute->value)
                ->where('status', MatchSubmissionStatus::Pending->value);
        });
    }

    private function applySearchFilter(Builder $query, string $search): void
    {
        $search = trim($search);
        if ($search === '') {
            return;
        }

        $like = '%'.$search.'%';
        $query->where(function (Builder $q) use ($like): void {
            $q->where('name', 'like', $like)
                ->orWhere('map', 'like', $like)
                ->orWhereHas('group', static fn (Builder $gq) => $gq->where('name', 'like', $like))
                ->orWhereHas('group.round', static fn (Builder $rq) => $rq->where('name', 'like', $like))
                ->orWhereHas('group.round.stage', static fn (Builder $sq) => $sq->where('name', 'like', $like))
                ->orWhereHas('group.round.stage.tournament', static fn (Builder $tq) => $tq->where('name', 'like', $like))
                ->orWhereHas('scrimSession.series', static fn (Builder $sq) => $sq->where('name', 'like', $like))
                ->orWhereHas('teams', static fn (Builder $tq) => $tq->where('name', 'like', $like)->orWhere('short_name', 'like', $like));
        });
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
