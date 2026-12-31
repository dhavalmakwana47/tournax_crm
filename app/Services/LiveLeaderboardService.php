<?php

declare(strict_types=1);

namespace App\Services;

use App\Enums\MatchStatus;
use App\Enums\ObsLeaderboardScope;
use App\Models\GameMatch;
use App\Models\PointSystem;
use App\Models\ScrimSeries;
use App\Models\ScrimSession;
use App\Models\Team;
use App\Models\Tournament;
use App\Repositories\Contracts\LiveMatchScoreRepositoryInterface;
use Illuminate\Support\Collection;

class LiveLeaderboardService
{
    public function __construct(
        private readonly LiveMatchScoreRepositoryInterface $repository,
    ) {}

    /**
     * Build live broadcast standings across any of the 5 scopes without mutating official leaderboards.
     *
     * @return array<string, mixed>
     */
    public function getScopeStandings(
        Tournament $tournament,
        ObsLeaderboardScope $scope,
        int $targetId,
        ?int $activeMatchId = null
    ): array {
        $maxPlayers = $this->resolveModeMaxPlayers($tournament->mode?->value);
        $meta       = $this->resolveScopeMeta($tournament, $scope, $targetId);

        if ($scope === ObsLeaderboardScope::Match) {
            return $this->buildMatchScopePayload($tournament, $meta, $targetId, $maxPlayers);
        }

        return $this->buildAggregateScopePayload($tournament, $scope, $targetId, $meta, $maxPlayers, $activeMatchId);
    }

    /**
     * Build live broadcast standings for a Scrim Series (Match live or Slot Session standings).
     *
     * @return array<string, mixed>
     */
    public function getScrimScopeStandings(
        ScrimSeries $series,
        ObsLeaderboardScope $scope,
        int $targetId,
        ?int $activeMatchId = null
    ): array {
        $maxPlayers = $this->resolveModeMaxPlayers($series->mode?->value);

        if ($scope === ObsLeaderboardScope::Match) {
            $match = $this->repository->findMatchInScrimSeries((int) $series->id, $targetId);
            $meta  = $this->resolveScrimMatchMeta($match);
            if (! $match) {
                return $this->formatScrimPayload($series, ObsLeaderboardScope::Match, 0, $meta, [], false, $maxPlayers);
            }

            $matchData = $this->buildSingleMatchData($match, $maxPlayers);

            return $this->formatScrimPayload(
                $series,
                ObsLeaderboardScope::Match,
                $targetId,
                $meta,
                $matchData['rows'],
                $matchData['is_live'],
                $maxPlayers
            );
        }

        $session = $this->resolveTargetScrimSession((int) $series->id, $targetId, $activeMatchId);
        $meta    = $this->resolveScrimSessionMeta($series, $session);
        if (! $session) {
            return $this->formatScrimPayload($series, ObsLeaderboardScope::Group, $targetId, $meta, [], false, $maxPlayers);
        }

        $rowsByTeam = [];
        foreach ($this->repository->getTeamsInScrimSession((int) $session->id) as $team) {
            $rowsByTeam[$team->id] = $this->zeroTeamRow($team, $maxPlayers);
        }

        $completedAgg = $this->repository->getCompletedResultsForScrimSession((int) $session->id, $activeMatchId);
        $liveMatches  = $this->repository->getLiveMatchesForScrimSession((int) $session->id);
        $fallbackTeamIds = $activeMatchId !== null
            ? $this->resolveScrimMatchParticipantTeamIds((int) $series->id, $activeMatchId)
            : [];

        $compiled = $this->compileAggregateRows(
            $rowsByTeam,
            $completedAgg,
            $liveMatches,
            $maxPlayers,
            $activeMatchId,
            $fallbackTeamIds
        );

        return $this->formatScrimPayload(
            $series,
            ObsLeaderboardScope::Group,
            (int) $session->id,
            $meta,
            $compiled['rows'],
            $compiled['is_live'],
            $maxPlayers,
            $compiled['has_match_kills']
        );
    }

    /**
     * Compute live provisional standings for a single match from `live_match_scores`.
     *
     * @return list<array<string, mixed>>
     */
    public function buildMatchLiveRows(GameMatch $match, Collection $liveScores, int $maxPlayers): array
    {
        [$killMultiplier, $placementRules] = $this->resolveScoringRules($match);
        $aliveCount = $liveScores->where('is_eliminated', false)->count();
        $totalTeams = $liveScores->count();
        $slotByTeam = $this->resolveSlotMap($match);

        $rows = [];
        foreach ($liveScores as $score) {
            $provisionalRank = $score->is_eliminated
                ? (int) ($score->eliminated_rank ?? $totalTeams)
                : ($aliveCount === 1 ? 1 : null);

            $placementPts = $provisionalRank !== null
                ? (int) round($placementRules[$provisionalRank] ?? 0.0)
                : 0;
            $killPts      = (int) round($score->kills * $killMultiplier);
            $totalPts     = $placementPts + $killPts + $score->bonus_points - $score->penalty_points;

            $rows[] = [
                'team_id'          => (int) $score->team_id,
                'slot'             => $slotByTeam[(int) $score->team_id] ?? null,
                'team_name'        => $score->team?->name ?? 'Unknown Squad',
                'team_short_name'  => $this->shortTag($score->team),
                'team_logo'        => $score->team?->logo,
                'matches'          => 1,
                'wins'             => $provisionalRank === 1 ? 1 : 0,
                'kills'            => (int) $score->kills,
                'match_kills'      => (int) $score->kills,
                'kill_points'      => $killPts,
                'placement_points' => $placementPts,
                'bonus_points'     => (int) $score->bonus_points,
                'penalty_points'   => (int) $score->penalty_points,
                'points'           => $totalPts,
                'alive_players'    => (int) $score->alive_players,
                'knocked_players'  => (int) ($score->knocked_players ?? 0),
                'max_players'      => $maxPlayers,
                'is_eliminated'    => (bool) $score->is_eliminated,
                'eliminated_rank'  => $provisionalRank,
                'in_live_match'    => true,
                'wwcd'             => $provisionalRank === 1,
            ];
        }

        return $this->sortAndRank($rows);
    }

    /**
     * @return array{0: float, 1: array<int, float>}
     */
    public function resolveScoringRules(GameMatch $match): array
    {
        if ($match->isScrimMatch()) {
            $pointSystem = $match->scrimSession?->pointSystem
                ?? $match->scrimSession?->series?->pointSystem;
        } else {
            $pointSystem = $match->group?->pointSystems?->where('status', true)->first();
        }

        if (! $pointSystem instanceof PointSystem) {
            $pointSystem = $this->repository->getDefaultPointSystem();
        }

        $killMultiplier = $pointSystem ? (float) $pointSystem->kill_point : 1.0;
        $placementRules = [];

        if ($pointSystem) {
            foreach ($pointSystem->rules as $rule) {
                $placementRules[(int) $rule->placement] = (float) $rule->placement_points;
            }
        }

        return [$killMultiplier, $placementRules];
    }

    /**
     * @param array<string, mixed> $meta
     * @return array<string, mixed>
     */
    private function buildMatchScopePayload(
        Tournament $tournament,
        array $meta,
        int $matchId,
        int $maxPlayers
    ): array {
        $match = $this->repository->findMatchInTournament($tournament->id, $matchId);
        if (! $match) {
            return $this->emptyPayload($tournament, ObsLeaderboardScope::Match, $meta, $maxPlayers);
        }

        $matchData = $this->buildSingleMatchData($match, $maxPlayers);

        return $this->formatPayload(
            $tournament,
            ObsLeaderboardScope::Match,
            $matchId,
            $meta,
            $matchData['rows'],
            $matchData['is_live'],
            $maxPlayers
        );
    }

    /**
     * Build ranked rows + live flag for a single tournament or scrim match.
     *
     * @return array{rows: list<array<string, mixed>>, is_live: bool}
     */
    private function buildSingleMatchData(GameMatch $match, int $maxPlayers): array
    {
        $slottedTeams   = $this->resolveSlottedTeams($match);
        $slottedTeamIds = $slottedTeams->pluck('id')->map(static fn ($id): int => (int) $id)->all();

        $liveScores = $this->repository->getByMatch($match->id);

        if ($liveScores->isNotEmpty()) {
            $scopedLiveScores = $match->status === MatchStatus::Completed && $slottedTeamIds === []
                ? $liveScores
                : $liveScores->whereIn('team_id', $slottedTeamIds)->values();

            return [
                'rows'    => $this->buildMatchLiveRows($match, $scopedLiveScores, $maxPlayers),
                'is_live' => $match->status === MatchStatus::Live,
            ];
        }

        $completed = $this->repository->getCompletedMatchResults($match->id);
        if ($completed->isNotEmpty()) {
            $slotByTeam = $this->resolveSlotMap($match);
            $rows = $completed->map(fn ($res) => [
                'team_id'          => (int) $res->team_id,
                'slot'             => $slotByTeam[(int) $res->team_id] ?? null,
                'team_name'        => $res->team?->name ?? 'Unknown Squad',
                'team_short_name'  => $this->shortTag($res->team),
                'team_logo'        => $res->team?->logo,
                'matches'          => 1,
                'wins'             => (int) $res->rank === 1 ? 1 : 0,
                'kills'            => (int) $res->kills,
                'match_kills'      => (int) $res->kills,
                'kill_points'      => (int) $res->kill_points,
                'placement_points' => (int) $res->placement_points,
                'bonus_points'     => (int) $res->bonus_points,
                'penalty_points'   => (int) $res->penalty_points,
                'points'           => (int) $res->total_points,
                'alive_players'    => (int) $res->rank === 1 ? $maxPlayers : 0,
                'knocked_players'  => 0,
                'max_players'      => $maxPlayers,
                'is_eliminated'    => (int) $res->rank !== 1,
                'eliminated_rank'  => (int) $res->rank,
                'in_live_match'    => false,
                'wwcd'             => (int) $res->rank === 1,
            ])->values()->all();

            return [
                'rows'    => $this->sortAndRank($rows),
                'is_live' => false,
            ];
        }

        $rows = $slottedTeams->map(fn (Team $team) => $this->zeroTeamRow($team, $maxPlayers))->values()->all();

        return [
            'rows'    => $this->sortAndRank($rows),
            'is_live' => $match->status === MatchStatus::Live,
        ];
    }

    /**
     * @param array<string, mixed> $meta
     * @return array<string, mixed>
     */
    private function buildAggregateScopePayload(
        Tournament $tournament,
        ObsLeaderboardScope $scope,
        int $targetId,
        array $meta,
        int $maxPlayers,
        ?int $activeMatchId = null
    ): array {
        $rowsByTeam = [];

        foreach ($this->repository->getTeamsInScope($tournament->id, $scope, $targetId) as $team) {
            $rowsByTeam[$team->id] = $this->zeroTeamRow($team, $maxPlayers);
        }

        $completedAgg    = $this->repository->getCompletedResultsForScope($tournament->id, $scope, $targetId, $activeMatchId);
        $liveMatches     = $this->repository->getLiveMatchesForScope($tournament->id, $scope, $targetId);
        $fallbackTeamIds = $activeMatchId !== null
            ? $this->resolveMatchParticipantTeamIds($tournament->id, $activeMatchId)
            : [];

        $compiled = $this->compileAggregateRows(
            $rowsByTeam,
            $completedAgg,
            $liveMatches,
            $maxPlayers,
            $activeMatchId,
            $fallbackTeamIds
        );

        return $this->formatPayload(
            $tournament,
            $scope,
            $targetId,
            $meta,
            $compiled['rows'],
            $compiled['is_live'],
            $maxPlayers,
            $compiled['has_match_kills']
        );
    }

    /**
     * Merge cumulative completed results + active live match scores across Tournament or Scrim aggregate scopes.
     *
     * @param array<int, array<string, mixed>> $rowsByTeam
     * @param list<int> $fallbackTeamIds
     * @return array{rows: list<array<string, mixed>>, is_live: bool, has_match_kills: bool}
     */
    private function compileAggregateRows(
        array $rowsByTeam,
        Collection $completedAgg,
        Collection $liveMatches,
        int $maxPlayers,
        ?int $activeMatchId,
        array $fallbackTeamIds
    ): array {
        foreach ($completedAgg as $agg) {
            $teamId = (int) $agg->team_id;
            $rowsByTeam[$teamId] = [
                'team_id'          => $teamId,
                'team_name'        => (string) $agg->team_name,
                'team_short_name'  => $this->shortTagFromStrings($agg->team_short_name, $agg->team_name),
                'team_logo'        => $agg->team_logo,
                'matches'          => (int) $agg->matches,
                'wins'             => (int) $agg->wins,
                'kills'            => (int) $agg->kills,
                'match_kills'      => null,
                'kill_points'      => (int) ($agg->kill_points ?? 0),
                'placement_points' => (int) $agg->placement_points,
                'bonus_points'     => 0,
                'penalty_points'   => 0,
                'points'           => (int) $agg->points,
                'alive_players'    => $maxPlayers,
                'knocked_players'  => 0,
                'max_players'      => $maxPlayers,
                'is_eliminated'    => false,
                'eliminated_rank'  => null,
                'in_live_match'    => false,
                'wwcd'             => (int) $agg->wins > 0,
            ];
        }

        $hasMatchKills        = false;
        $hasSelectedLiveMatch = false;
        $activeMatchTeamIds   = [];

        foreach ($liveMatches as $liveMatch) {
            if ($activeMatchId !== null && (int) $liveMatch->id !== $activeMatchId) {
                continue;
            }

            if ($activeMatchId !== null && (int) $liveMatch->id === $activeMatchId) {
                $hasSelectedLiveMatch = true;
            }

            $slottedIds      = $this->resolveSlottedTeams($liveMatch)->pluck('id')->map(static fn ($id): int => (int) $id)->all();
            $scopedScores    = $slottedIds !== []
                ? $liveMatch->liveScores->whereIn('team_id', $slottedIds)->values()
                : $liveMatch->liveScores;
            $liveRows        = $this->buildMatchLiveRows($liveMatch, $scopedScores, $maxPlayers);
            $isChosenOrFirst = $activeMatchId === null || (int) $liveMatch->id === $activeMatchId;

            if ($activeMatchId !== null && (int) $liveMatch->id === $activeMatchId) {
                $activeMatchTeamIds = $slottedIds !== []
                    ? $slottedIds
                    : $scopedScores->pluck('team_id')->map(static fn ($id): int => (int) $id)->unique()->values()->all();
            }

            foreach ($liveRows as $liveRow) {
                $tid = (int) $liveRow['team_id'];
                if (! isset($rowsByTeam[$tid])) {
                    $rowsByTeam[$tid] = $liveRow;
                    if ($isChosenOrFirst) {
                        $rowsByTeam[$tid]['match_kills']   = (int) $liveRow['kills'];
                        $rowsByTeam[$tid]['in_live_match'] = true;
                        $hasMatchKills = true;
                    } else {
                        $rowsByTeam[$tid]['match_kills'] = null;
                    }
                    continue;
                }

                $rowsByTeam[$tid]['matches']          += 1;
                $rowsByTeam[$tid]['wins']             += $liveRow['wins'];
                $rowsByTeam[$tid]['kills']            += $liveRow['kills'];
                $rowsByTeam[$tid]['kill_points']      += $liveRow['kill_points'];
                $rowsByTeam[$tid]['placement_points'] += $liveRow['placement_points'];
                $rowsByTeam[$tid]['points']           += $liveRow['points'];

                if ($isChosenOrFirst) {
                    $rowsByTeam[$tid]['match_kills']     = (int) $liveRow['kills'];
                    $rowsByTeam[$tid]['alive_players']   = $liveRow['alive_players'];
                    $rowsByTeam[$tid]['knocked_players'] = (int) ($liveRow['knocked_players'] ?? 0);
                    $rowsByTeam[$tid]['is_eliminated']   = $liveRow['is_eliminated'];
                    $rowsByTeam[$tid]['eliminated_rank'] = $liveRow['eliminated_rank'];
                    $rowsByTeam[$tid]['in_live_match']   = true;
                    $hasMatchKills = true;
                }

                $rowsByTeam[$tid]['wwcd'] = $rowsByTeam[$tid]['wins'] > 0;
            }
        }

        if ($activeMatchId !== null && ! $hasMatchKills) {
            $chosenCompleted = $this->repository->getCompletedMatchResults($activeMatchId);
            if ($chosenCompleted->isNotEmpty()) {
                $hasMatchKills = true;
                if ($activeMatchTeamIds === []) {
                    $activeMatchTeamIds = $chosenCompleted->pluck('team_id')
                        ->map(static fn ($id): int => (int) $id)
                        ->unique()
                        ->values()
                        ->all();
                }
                foreach ($rowsByTeam as $tid => $row) {
                    $rowsByTeam[$tid]['match_kills']   = 0;
                    $rowsByTeam[$tid]['alive_players'] = 0;
                    $rowsByTeam[$tid]['is_eliminated'] = false;
                }
                foreach ($chosenCompleted as $res) {
                    $tid = (int) $res->team_id;
                    if (! isset($rowsByTeam[$tid])) {
                        continue;
                    }
                    $isWinner = (int) $res->rank === 1;
                    $rowsByTeam[$tid]['match_kills']   = (int) $res->kills;
                    $rowsByTeam[$tid]['alive_players'] = $isWinner ? $maxPlayers : 0;
                    $rowsByTeam[$tid]['is_eliminated'] = ! $isWinner;
                }
            }
        }

        if ($activeMatchId !== null && $activeMatchTeamIds === []) {
            $activeMatchTeamIds = $fallbackTeamIds;
        }

        $rankedRows = $this->sortAndRank(array_values($rowsByTeam));
        $scopedRows = $activeMatchId !== null
            ? $this->filterRowsForActiveMatch($rankedRows, $activeMatchTeamIds)
            : $rankedRows;

        return [
            'rows'            => $scopedRows,
            'is_live'         => $activeMatchId !== null ? $hasSelectedLiveMatch : $liveMatches->isNotEmpty(),
            'has_match_kills' => $hasMatchKills,
        ];
    }

    /**
     * Resolve participating team IDs for a specific match so Group/Round/Stage/Tournament OBS overlays
     * opened from that match only show squads competing in it.
     *
     * @return list<int>
     */
    private function resolveMatchParticipantTeamIds(int $tournamentId, int $matchId): array
    {
        $match = $this->repository->findMatchInTournament($tournamentId, $matchId);
        if (! $match) {
            return [];
        }

        $slottedIds = $this->resolveSlottedTeams($match)
            ->pluck('id')
            ->map(static fn ($id): int => (int) $id)
            ->values()
            ->all();

        if ($slottedIds !== []) {
            return $slottedIds;
        }

        $groupTeamIds = $match->group?->teams
            ? $match->group->teams->pluck('id')->map(static fn ($id): int => (int) $id)->values()->all()
            : [];

        return $groupTeamIds;
    }

    /**
     * @param list<array<string, mixed>> $rankedRows
     * @param list<int> $activeMatchTeamIds
     * @return list<array<string, mixed>>
     */
    private function filterRowsForActiveMatch(array $rankedRows, array $activeMatchTeamIds): array
    {
        if ($activeMatchTeamIds === []) {
            return $rankedRows;
        }

        $allowedLookup = array_flip($activeMatchTeamIds);
        $filtered = array_values(array_filter(
            $rankedRows,
            static fn (array $row): bool => isset($allowedLookup[(int) $row['team_id']]),
        ));

        return $filtered !== [] ? $filtered : $rankedRows;
    }

    /**
     * Sort strictly by official BGMI rules: Total Points > Placement Points > Kill Points > Kills > Wins > Active Squads First > Team Name.
     *
     * @param list<array<string, mixed>> $rows
     * @return list<array<string, mixed>>
     */
    private function sortAndRank(array $rows): array
    {
        usort($rows, function (array $a, array $b): int {
            if ($a['points'] !== $b['points']) {
                return $b['points'] <=> $a['points'];
            }
            if (($a['placement_points'] ?? 0) !== ($b['placement_points'] ?? 0)) {
                return ($b['placement_points'] ?? 0) <=> ($a['placement_points'] ?? 0);
            }
            if (($a['kill_points'] ?? 0) !== ($b['kill_points'] ?? 0)) {
                return ($b['kill_points'] ?? 0) <=> ($a['kill_points'] ?? 0);
            }
            if ($a['kills'] !== $b['kills']) {
                return $b['kills'] <=> $a['kills'];
            }
            if ($a['wins'] !== $b['wins']) {
                return $b['wins'] <=> $a['wins'];
            }
            if ($a['is_eliminated'] !== $b['is_eliminated']) {
                return ($a['is_eliminated'] ? 1 : 0) <=> ($b['is_eliminated'] ? 1 : 0);
            }

            return strcmp((string) $a['team_name'], (string) $b['team_name']);
        });

        foreach ($rows as $index => &$row) {
            $row['rank'] = $index + 1;
        }
        unset($row);

        return $rows;
    }

    /** @return array<string, mixed> */
    private function zeroTeamRow(Team $team, int $maxPlayers): array
    {
        return [
            'team_id'          => (int) $team->id,
            'slot'             => $team->pivot?->slot !== null ? (int) $team->pivot->slot : null,
            'team_name'        => $team->name,
            'team_short_name'  => $this->shortTag($team),
            'team_logo'        => $team->logo,
            'matches'          => 0,
            'wins'             => 0,
            'kills'            => 0,
            'match_kills'      => null,
            'kill_points'      => 0,
            'placement_points' => 0,
            'bonus_points'     => 0,
            'penalty_points'   => 0,
            'points'           => 0,
            'alive_players'    => $maxPlayers,
            'knocked_players'  => 0,
            'max_players'      => $maxPlayers,
            'is_eliminated'    => false,
            'eliminated_rank'  => null,
            'in_live_match'    => false,
            'wwcd'             => false,
        ];
    }

    /**
     * @param array<string, mixed> $meta
     * @param list<array<string, mixed>> $rows
     * @return array<string, mixed>
     */
    private function formatPayload(
        Tournament $tournament,
        ObsLeaderboardScope $scope,
        int $targetId,
        array $meta,
        array $rows,
        bool $isLive,
        int $maxPlayers,
        ?bool $hasMatchKills = null
    ): array {
        return $this->buildFormattedPayload(
            tournamentId:  (int) $tournament->id,
            scrimSeriesId: null,
            eventName:     $tournament->name,
            organizerName: $this->resolveOrganizerName($tournament),
            gameName:      $tournament->game?->name ?? 'BGMI',
            scope:         $scope,
            targetId:      $targetId,
            meta:          $meta,
            rows:          $rows,
            isLive:        $isLive,
            maxPlayers:    $maxPlayers,
            hasMatchKills: $hasMatchKills,
        );
    }

    /**
     * @param array<string, mixed> $meta
     * @param list<array<string, mixed>> $rows
     * @return array<string, mixed>
     */
    private function formatScrimPayload(
        ScrimSeries $series,
        ObsLeaderboardScope $scope,
        int $targetId,
        array $meta,
        array $rows,
        bool $isLive,
        int $maxPlayers,
        ?bool $hasMatchKills = null
    ): array {
        return $this->buildFormattedPayload(
            tournamentId:  0,
            scrimSeriesId: (int) $series->id,
            eventName:     $series->name,
            organizerName: $this->resolveOrganizerName($series),
            gameName:      $series->game?->name ?? 'BGMI',
            scope:         $scope,
            targetId:      $targetId,
            meta:          $meta,
            rows:          $rows,
            isLive:        $isLive,
            maxPlayers:    $maxPlayers,
            hasMatchKills: $hasMatchKills,
        );
    }

    private function resolveOrganizerName(Tournament|ScrimSeries $event): string
    {
        if (! $event->relationLoaded('creator') && $event->exists && $event->created_by) {
            $event->loadMissing('creator.organization');
        }

        $creator = $event->relationLoaded('creator') ? $event->creator : null;
        if ($creator === null) {
            return '';
        }

        if ($creator->relationLoaded('organization') && $creator->organization?->name) {
            return (string) $creator->organization->name;
        }

        return (string) ($creator->name ?? '');
    }

    /**
     * @param array<string, mixed> $meta
     * @param list<array<string, mixed>> $rows
     * @return array<string, mixed>
     */
    private function buildFormattedPayload(
        int $tournamentId,
        ?int $scrimSeriesId,
        string $eventName,
        string $organizerName,
        string $gameName,
        ObsLeaderboardScope $scope,
        int $targetId,
        array $meta,
        array $rows,
        bool $isLive,
        int $maxPlayers,
        ?bool $hasMatchKills = null
    ): array {
        $aliveSquads  = count(array_filter($rows, static fn (array $r): bool => ! $r['is_eliminated']));
        $alivePlayers = array_sum(array_map(static fn (array $r): int => (int) $r['alive_players'], $rows));

        return [
            'tournament_id'   => $tournamentId,
            'scrim_series_id' => $scrimSeriesId,
            'tournament_name' => $eventName,
            'organizer_name'  => $organizerName,
            'game_name'       => $gameName,
            'scope'           => $scope->value,
            'scope_label'     => $meta['scope_label'],
            'subtitle'        => $meta['subtitle'],
            'target_id'       => $targetId,
            'scope_ids'       => $meta['scope_ids'],
            'is_live'         => $isLive,
            'has_match_kills' => $hasMatchKills ?? ($scope === ObsLeaderboardScope::Match),
            'alive_squads'    => $aliveSquads,
            'total_squads'    => count($rows),
            'alive_players'   => $alivePlayers,
            'max_players'     => $maxPlayers,
            'standings'       => $rows,
            'updated_at'      => now()->toISOString(),
        ];
    }

    private function resolveModeMaxPlayers(?string $mode): int
    {
        return match ($mode ?? 'squad') {
            'solo' => 1,
            'duo'  => 2,
            default => 4,
        };
    }

    private function resolveTargetScrimSession(int $seriesId, int $targetId, ?int $activeMatchId): ?ScrimSession
    {
        if ($targetId > 0) {
            $session = $this->repository->findScrimSessionInSeries($seriesId, $targetId);
            if ($session instanceof ScrimSession) {
                return $session;
            }
        }

        if ($activeMatchId !== null) {
            $match = $this->repository->findMatchInScrimSeries($seriesId, $activeMatchId);
            if ($match?->scrimSession instanceof ScrimSession) {
                return $match->scrimSession;
            }
        }

        return null;
    }

    /** @return list<int> */
    private function resolveScrimMatchParticipantTeamIds(int $seriesId, int $matchId): array
    {
        $match = $this->repository->findMatchInScrimSeries($seriesId, $matchId);
        if (! $match) {
            return [];
        }

        $slottedIds = $this->resolveSlottedTeams($match)
            ->pluck('id')
            ->map(static fn ($id): int => (int) $id)
            ->values()
            ->all();

        if ($slottedIds !== []) {
            return $slottedIds;
        }

        return $match->scrim_session_id
            ? $this->repository->getTeamsInScrimSession((int) $match->scrim_session_id)
                ->pluck('id')
                ->map(static fn ($id): int => (int) $id)
                ->values()
                ->all()
            : [];
    }

    /** @return array<string, mixed> */
    private function resolveScrimMatchMeta(?GameMatch $match): array
    {
        $slotLabel = $match?->scrimSession?->slotTemplate?->displayLabel();

        return [
            'scope_label' => $match ? ($match->name ?: "Match {$match->match_number}") : 'Match',
            'subtitle'    => $match
                ? trim(($slotLabel ? "{$slotLabel} · " : '') . ($match->map ?: 'Erangel'))
                : 'Scrim Match Standings',
            'scope_ids'   => [
                'match_id'         => $match?->id,
                'scrim_session_id' => $match?->scrim_session_id,
                'scrim_series_id'  => $match?->scrimSession?->scrim_series_id,
            ],
        ];
    }

    /** @return array<string, mixed> */
    private function resolveScrimSessionMeta(ScrimSeries $series, ?ScrimSession $session): array
    {
        $slotLabel = $session?->slotTemplate?->displayLabel();
        $dateLabel = $session?->session_date?->format('M d');

        return [
            'scope_label' => $slotLabel ? "Slot · {$slotLabel}" : 'Slot Standings',
            'subtitle'    => trim(implode(' · ', array_filter([$series->name, $dateLabel]))),
            'scope_ids'   => [
                'scrim_session_id' => $session?->id,
                'scrim_series_id'  => $series->id,
            ],
        ];
    }

    /**
     * @param array<string, mixed> $meta
     * @return array<string, mixed>
     */
    private function emptyPayload(Tournament $tournament, ObsLeaderboardScope $scope, array $meta, int $maxPlayers): array
    {
        return $this->formatPayload($tournament, $scope, 0, $meta, [], false, $maxPlayers);
    }

    /** @return array<string, mixed> */
    private function resolveScopeMeta(Tournament $tournament, ObsLeaderboardScope $scope, int $targetId): array
    {
        if ($scope === ObsLeaderboardScope::Match) {
            $match = $this->repository->findMatchInTournament($tournament->id, $targetId);

            return [
                'scope_label' => $match ? ($match->name ?: "Match {$match->match_number}") : 'Match',
                'subtitle'    => $match
                    ? trim(($match->group?->name ? "{$match->group->name} · " : '') . ($match->map ?: 'Erangel'))
                    : 'Match Standings',
                'scope_ids'   => [
                    'match_id' => $match?->id,
                    'group_id' => $match?->group_id,
                    'round_id' => $match?->group?->round_id,
                    'stage_id' => $match?->group?->round?->stage_id,
                ],
            ];
        }

        if ($scope === ObsLeaderboardScope::Group) {
            $group = $this->repository->findGroupInTournament($tournament->id, $targetId);

            return [
                'scope_label' => $group ? "Overall · {$group->name}" : 'Group Standings',
                'subtitle'    => $group?->round?->stage?->name
                    ? "{$group->round->stage->name} · {$group->round->name}"
                    : 'Group Standings',
                'scope_ids'   => [
                    'group_id' => $group?->id,
                    'round_id' => $group?->round_id,
                    'stage_id' => $group?->round?->stage_id,
                ],
            ];
        }

        if ($scope === ObsLeaderboardScope::Round) {
            $round = $this->repository->findRoundInTournament($tournament->id, $targetId);

            return [
                'scope_label' => $round ? "Overall · {$round->name}" : 'Round Standings',
                'subtitle'    => $round?->stage?->name ?? 'Round Standings',
                'scope_ids'   => [
                    'round_id' => $round?->id,
                    'stage_id' => $round?->stage_id,
                ],
            ];
        }

        if ($scope === ObsLeaderboardScope::Stage) {
            $stage = $this->repository->findStageInTournament($tournament->id, $targetId);

            return [
                'scope_label' => $stage ? "Overall · {$stage->name}" : 'Stage Standings',
                'subtitle'    => 'Stage Standings',
                'scope_ids'   => [
                    'stage_id' => $stage?->id,
                ],
            ];
        }

        return [
            'scope_label' => 'Overall Standings',
            'subtitle'    => $tournament->name,
            'scope_ids'   => ['tournament_id' => $tournament->id],
        ];
    }

    private function shortTag(?Team $team): string
    {
        if (! $team) {
            return 'TEAM';
        }

        return $this->shortTagFromStrings($team->short_name, $team->name);
    }

    private function shortTagFromStrings(?string $shortName, ?string $name): string
    {
        $clean = trim((string) $shortName);
        if ($clean !== '') {
            return strtoupper(substr($clean, 0, 5));
        }

        $fallback = preg_replace('/[^A-Za-z0-9]/', '', (string) $name) ?: 'TEAM';

        return strtoupper(substr($fallback, 0, 4));
    }

    private function resolveSlottedTeams(GameMatch $match): Collection
    {
        if (! $match->relationLoaded('teams')) {
            return collect();
        }

        return $match->teams
            ->filter(static fn (Team $team): bool => $team->pivot?->slot !== null && (int) $team->pivot->slot > 0)
            ->sortBy(static fn (Team $team): int => (int) ($team->pivot?->slot ?? PHP_INT_MAX))
            ->values();
    }

    /** @return array<int, int> */
    private function resolveSlotMap(GameMatch $match): array
    {
        return $this->resolveSlottedTeams($match)
            ->mapWithKeys(static fn (Team $team): array => [(int) $team->id => (int) $team->pivot->slot])
            ->all();
    }
}

