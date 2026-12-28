<?php

declare(strict_types=1);

namespace App\Repositories\Eloquent;

use App\Enums\MatchStatus;
use App\Enums\ObsLeaderboardScope;
use App\Enums\ScrimBookingStatus;
use App\Models\GameMatch;
use App\Models\Group;
use App\Models\LiveMatchScore;
use App\Models\MatchResult;
use App\Models\PointSystem;
use App\Models\Round;
use App\Models\ScrimSeries;
use App\Models\ScrimSession;
use App\Models\Stage;
use App\Models\Team;
use App\Models\Tournament;
use App\Repositories\Contracts\LiveMatchScoreRepositoryInterface;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Collection as SupportCollection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class LiveMatchScoreRepository implements LiveMatchScoreRepositoryInterface
{
    public function findMatchWithContext(int $matchId): GameMatch
    {
        return GameMatch::with([
            'group.round.stage.tournament.game',
            'group.teams',
            'group.pointSystems' => fn ($q) => $q->where('status', true)->with([
                'rules' => fn ($r) => $r->orderBy('placement'),
            ]),
            'scrimSession.series.game',
            'scrimSession.series.pointSystem.rules' => fn ($r) => $r->orderBy('placement'),
            'scrimSession.slotTemplate',
            'scrimSession.pointSystem.rules' => fn ($r) => $r->orderBy('placement'),
            'scrimSession.matches' => fn ($q) => $q->orderBy('match_number'),
            'teams',
            'liveScores.team',
            'results.team',
        ])->findOrFail($matchId);
    }

    public function findMatchWithContextForUpdate(int $matchId): GameMatch
    {
        GameMatch::query()->whereKey($matchId)->lockForUpdate()->firstOrFail();

        return $this->findMatchWithContext($matchId);
    }

    public function getByMatchForUpdate(int $matchId): Collection
    {
        return LiveMatchScore::with('team')
            ->where('match_id', $matchId)
            ->lockForUpdate()
            ->get();
    }

    public function bumpLiveVersion(GameMatch $match): int
    {
        GameMatch::query()->whereKey($match->id)->increment('live_version');
        $freshVersion = (int) GameMatch::query()->whereKey($match->id)->value('live_version');
        $match->live_version = $freshVersion;

        return $freshVersion;
    }

    public function getDefaultPointSystem(): ?PointSystem
    {
        return PointSystem::with(['rules' => fn ($q) => $q->orderBy('placement')])
            ->whereNull('group_id')
            ->where('is_default', true)
            ->where('status', true)
            ->first();
    }

    public function ensureTournamentObsToken(Tournament $tournament): string
    {
        if (! empty($tournament->obs_token)) {
            return $tournament->obs_token;
        }

        $token = Str::random(32);
        $tournament->update(['obs_token' => $token]);

        return $token;
    }

    public function ensureScrimObsToken(ScrimSeries $series): string
    {
        if (! empty($series->obs_token)) {
            return $series->obs_token;
        }

        $token = Str::random(32);
        $series->update(['obs_token' => $token]);

        return $token;
    }

    public function findTournamentByObsToken(string $token): ?Tournament
    {
        return Tournament::with('game')
            ->where('obs_token', $token)
            ->first();
    }

    public function findScrimSeriesByObsToken(string $token): ?ScrimSeries
    {
        return ScrimSeries::with(['game', 'pointSystem.rules'])
            ->where('obs_token', $token)
            ->first();
    }

    public function findMatchInTournament(int $tournamentId, int $matchId): ?GameMatch
    {
        return GameMatch::with([
            'group.round.stage',
            'group.teams',
            'group.pointSystems' => fn ($q) => $q->where('status', true)->with('rules'),
            'teams',
        ])
            ->where('id', $matchId)
            ->whereHas('group.round.stage', fn ($q) => $q->where('tournament_id', $tournamentId))
            ->first();
    }

    public function findMatchInScrimSeries(int $seriesId, int $matchId): ?GameMatch
    {
        return GameMatch::with([
            'scrimSession.series.pointSystem.rules' => fn ($r) => $r->orderBy('placement'),
            'scrimSession.slotTemplate',
            'scrimSession.pointSystem.rules' => fn ($r) => $r->orderBy('placement'),
            'teams',
        ])
            ->where('id', $matchId)
            ->whereHas('scrimSession', fn ($q) => $q->where('scrim_series_id', $seriesId))
            ->first();
    }

    public function findScrimSessionInSeries(int $seriesId, int $sessionId): ?ScrimSession
    {
        return ScrimSession::with(['slotTemplate', 'series.game'])
            ->where('id', $sessionId)
            ->where('scrim_series_id', $seriesId)
            ->first();
    }

    public function loadScrimSessionsForLiveScorer(ScrimSeries $series, int $sessionId): ScrimSeries
    {
        return $series->load([
            'sessions' => fn ($q) => $q->where('id', $sessionId)->with([
                'slotTemplate',
                'matches' => fn ($m) => $m->orderBy('match_number'),
            ]),
        ]);
    }

    public function findGroupInTournament(int $tournamentId, int $groupId): ?Group
    {
        return Group::with('round.stage')
            ->where('id', $groupId)
            ->whereHas('round.stage', fn ($q) => $q->where('tournament_id', $tournamentId))
            ->first();
    }

    public function findRoundInTournament(int $tournamentId, int $roundId): ?Round
    {
        return Round::with('stage')
            ->where('id', $roundId)
            ->whereHas('stage', fn ($q) => $q->where('tournament_id', $tournamentId))
            ->first();
    }

    public function findStageInTournament(int $tournamentId, int $stageId): ?Stage
    {
        return Stage::where('id', $stageId)
            ->where('tournament_id', $tournamentId)
            ->first();
    }

    public function getByMatch(int $matchId): Collection
    {
        return LiveMatchScore::with('team')
            ->where('match_id', $matchId)
            ->get();
    }

    public function seedMissingTeams(int $matchId, array $rows): void
    {
        if ($rows === []) {
            return;
        }

        DB::transaction(function () use ($rows): void {
            foreach ($rows as $row) {
                LiveMatchScore::firstOrCreate(
                    [
                        'match_id' => $row['match_id'],
                        'team_id'  => $row['team_id'],
                    ],
                    $row
                );
            }
        });
    }

    public function upsertRowsForMatch(array $rows): void
    {
        if ($rows === []) {
            return;
        }

        DB::transaction(function () use ($rows): void {
            foreach ($rows as $row) {
                LiveMatchScore::updateOrCreate(
                    [
                        'match_id' => $row['match_id'],
                        'team_id'  => $row['team_id'],
                    ],
                    $row
                );
            }
        });
    }

    public function saveTeamScore(LiveMatchScore $score, array $attributes): LiveMatchScore
    {
        $score->update($attributes);

        return $score->fresh(['team']);
    }

    public function markMatchLive(GameMatch $match): void
    {
        $updates = ['status' => MatchStatus::Live->value];
        if ($match->started_at === null) {
            $updates['started_at'] = now();
        }

        $match->update($updates);
    }

    public function resetMatchScores(int $matchId, int $defaultAlivePlayers): void
    {
        LiveMatchScore::where('match_id', $matchId)->update([
            'alive_players'   => $defaultAlivePlayers,
            'knocked_players' => 0,
            'is_eliminated'   => false,
            'eliminated_rank' => null,
            'kills'           => 0,
            'bonus_points'    => 0,
            'penalty_points'  => 0,
        ]);
    }

    public function clearByMatch(int $matchId): void
    {
        LiveMatchScore::where('match_id', $matchId)->delete();
    }

    /** @param list<int> $allowedTeamIds */
    public function pruneUnassignedTeams(int $matchId, array $allowedTeamIds): void
    {
        if ($allowedTeamIds === []) {
            $this->clearByMatch($matchId);
            return;
        }

        LiveMatchScore::where('match_id', $matchId)
            ->whereNotIn('team_id', $allowedTeamIds)
            ->delete();
    }

    public function getCompletedResultsForScope(
        int $tournamentId,
        ObsLeaderboardScope $scope,
        int $targetId,
        ?int $activeMatchId = null
    ): SupportCollection {
        $query = DB::table('match_results')
            ->join('matches', 'matches.id', '=', 'match_results.match_id')
            ->join('groups', 'groups.id', '=', 'matches.group_id')
            ->join('rounds', 'rounds.id', '=', 'groups.round_id')
            ->join('stages', 'stages.id', '=', 'rounds.stage_id')
            ->join('teams', 'teams.id', '=', 'match_results.team_id')
            ->where('stages.tournament_id', $tournamentId);

        if ($activeMatchId !== null) {
            // Other matches always use their submitted official match_results; only exclude the active live match itself.
            $query->where(function ($q) use ($activeMatchId): void {
                $q->where('matches.id', '!=', $activeMatchId)
                    ->orWhere('matches.status', '!=', MatchStatus::Live->value);
            });
        } else {
            $query->where('matches.status', '!=', MatchStatus::Live->value);
        }

        $query->select(
                'match_results.team_id',
                'teams.name as team_name',
                'teams.short_name as team_short_name',
                'teams.logo as team_logo',
                DB::raw('COUNT(match_results.match_id) as matches'),
                DB::raw('SUM(CASE WHEN match_results.rank = 1 THEN 1 ELSE 0 END) as wins'),
                DB::raw('SUM(match_results.kills) as kills'),
                DB::raw('SUM(match_results.kill_points) as kill_points'),
                DB::raw('SUM(match_results.placement_points) as placement_points'),
                DB::raw('SUM(match_results.total_points) as points')
            );

        match ($scope) {
            ObsLeaderboardScope::Match      => $query->where('matches.id', $targetId),
            ObsLeaderboardScope::Group      => $query->where('groups.id', $targetId),
            ObsLeaderboardScope::Round      => $query->where('rounds.id', $targetId),
            ObsLeaderboardScope::Stage      => $query->where('stages.id', $targetId),
            ObsLeaderboardScope::Tournament => null,
        };

        return $query
            ->groupBy('match_results.team_id', 'teams.name', 'teams.short_name', 'teams.logo')
            ->get();
    }

    public function getCompletedMatchResults(int $matchId): Collection
    {
        return MatchResult::with('team')
            ->where('match_id', $matchId)
            ->orderBy('rank', 'asc')
            ->get();
    }

    public function getLiveMatchesForScope(int $tournamentId, ObsLeaderboardScope $scope, int $targetId): Collection
    {
        $query = GameMatch::with([
            'liveScores.team',
            'teams',
            'group.pointSystems' => fn ($q) => $q->where('status', true)->with('rules'),
        ])->whereHas('group.round.stage', fn ($q) => $q->where('tournament_id', $tournamentId));

        if ($scope !== ObsLeaderboardScope::Match) {
            $query->where('status', MatchStatus::Live->value)
                ->whereHas('liveScores');
        } else {
            $query->where('id', $targetId);
        }

        match ($scope) {
            ObsLeaderboardScope::Match      => $query->where('id', $targetId),
            ObsLeaderboardScope::Group      => $query->where('group_id', $targetId),
            ObsLeaderboardScope::Round      => $query->whereHas('group', fn ($q) => $q->where('round_id', $targetId)),
            ObsLeaderboardScope::Stage      => $query->whereHas('group.round', fn ($q) => $q->where('stage_id', $targetId)),
            ObsLeaderboardScope::Tournament => null,
        };

        return $query->get();
    }

    public function getTeamsInScope(int $tournamentId, ObsLeaderboardScope $scope, int $targetId): Collection
    {
        return match ($scope) {
            ObsLeaderboardScope::Match => Team::whereHas('tournamentTeams', fn ($q) => $q->where('tournament_id', $tournamentId))
                ->whereIn('id', function ($sub) use ($targetId): void {
                    $sub->select('team_id')
                        ->from('match_team')
                        ->where('match_id', $targetId)
                        ->whereNotNull('slot')
                        ->where('slot', '>', 0);
                })
                ->get(),
            ObsLeaderboardScope::Group => Team::whereIn('id', function ($sub) use ($targetId): void {
                $sub->select('team_id')->from('group_team')->where('group_id', $targetId);
            })->get(),
            ObsLeaderboardScope::Round => Team::whereIn('id', function ($sub) use ($targetId): void {
                $sub->select('group_team.team_id')
                    ->from('group_team')
                    ->join('groups', 'groups.id', '=', 'group_team.group_id')
                    ->where('groups.round_id', $targetId);
            })->get(),
            ObsLeaderboardScope::Stage => Team::whereIn('id', function ($sub) use ($targetId): void {
                $sub->select('group_team.team_id')
                    ->from('group_team')
                    ->join('groups', 'groups.id', '=', 'group_team.group_id')
                    ->join('rounds', 'rounds.id', '=', 'groups.round_id')
                    ->where('rounds.stage_id', $targetId);
            })->get(),
            ObsLeaderboardScope::Tournament => Team::whereHas(
                'tournamentTeams',
                fn ($q) => $q->where('tournament_id', $tournamentId)
            )->get(),
        };
    }

    public function getCompletedResultsForScrimSession(int $sessionId, ?int $activeMatchId = null): SupportCollection
    {
        $query = DB::table('match_results')
            ->join('matches', 'matches.id', '=', 'match_results.match_id')
            ->join('teams', 'teams.id', '=', 'match_results.team_id')
            ->where('matches.scrim_session_id', $sessionId);

        if ($activeMatchId !== null) {
            $query->where(function ($q) use ($activeMatchId): void {
                $q->where('matches.id', '!=', $activeMatchId)
                    ->orWhere('matches.status', '!=', MatchStatus::Live->value);
            });
        } else {
            $query->where('matches.status', '!=', MatchStatus::Live->value);
        }

        return $query->select(
            'match_results.team_id',
            'teams.name as team_name',
            'teams.short_name as team_short_name',
            'teams.logo as team_logo',
            DB::raw('COUNT(match_results.match_id) as matches'),
            DB::raw('SUM(CASE WHEN match_results.rank = 1 THEN 1 ELSE 0 END) as wins'),
            DB::raw('SUM(match_results.kills) as kills'),
            DB::raw('SUM(match_results.kill_points) as kill_points'),
            DB::raw('SUM(match_results.placement_points) as placement_points'),
            DB::raw('SUM(match_results.total_points) as points')
        )
            ->groupBy('match_results.team_id', 'teams.name', 'teams.short_name', 'teams.logo')
            ->get();
    }

    public function getLiveMatchesForScrimSession(int $sessionId): Collection
    {
        return GameMatch::with([
            'liveScores.team',
            'teams',
            'scrimSession.pointSystem.rules' => fn ($r) => $r->orderBy('placement'),
            'scrimSession.series.pointSystem.rules' => fn ($r) => $r->orderBy('placement'),
        ])
            ->where('scrim_session_id', $sessionId)
            ->where('status', MatchStatus::Live->value)
            ->whereHas('liveScores')
            ->get();
    }

    public function getTeamsInScrimSession(int $sessionId): Collection
    {
        return Team::whereIn('id', function ($sub) use ($sessionId): void {
            $sub->select('team_id')
                ->from('scrim_bookings')
                ->where('scrim_session_id', $sessionId)
                ->where('status', ScrimBookingStatus::Confirmed->value);
        })->get();
    }
}
