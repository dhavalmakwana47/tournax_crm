<?php

declare(strict_types=1);

namespace App\Services;

use App\DTOs\LiveMatch\LiveScoreActionDTO;
use App\DTOs\SubmitMatchResultsDTO;
use App\Enums\MatchStatus;
use App\Enums\ObsLeaderboardScope;
use App\Events\LiveScoreUpdated;
use App\Exceptions\LiveScoreException;
use App\Models\GameMatch;
use App\Models\LiveMatchScore;
use App\Repositories\Contracts\LiveMatchScoreRepositoryInterface;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Throwable;

class LiveMatchScoreService
{
    public function __construct(
        private readonly LiveMatchScoreRepositoryInterface $repository,
        private readonly LiveLeaderboardService $liveLeaderboardService,
        private readonly MatchResultService $matchResultService,
    ) {}

    /**
     * Return panel data for the Organizer Live Scorer without altering official match results.
     *
     * @return array<string, mixed>
     */
    public function getPanelState(int $matchId, int $userId): array
    {
        $match      = $this->repository->findMatchWithContext($matchId);
        $isScrim    = $match->isScrimMatch();
        $tournament = $isScrim ? null : $match->group->round->stage->tournament;
        $series     = $isScrim ? $match->scrimSession?->series : null;
        $obsToken   = $isScrim
            ? ($series ? $this->repository->ensureScrimObsToken($series) : '')
            : $this->repository->ensureTournamentObsToken($tournament);
        $maxPlayers = $this->resolveMaxPlayers($match);

        $liveScores = $this->repository->getByMatch($matchId);

        if ($match->status !== MatchStatus::Completed) {
            $liveScores = $this->syncSlottedLiveScores($match, $liveScores, $userId, $maxPlayers);
        }

        [$killMultiplier, $placementRules] = $this->liveLeaderboardService->resolveScoringRules($match);

        $standingsPayload = $this->buildMatchPreviewPayload($match);

        return [
            'match'                 => $match,
            'tournament'            => $tournament,
            'scrim_series'          => $series,
            'is_scrim'              => $isScrim,
            'obs_token'             => $obsToken,
            'max_players'           => $maxPlayers,
            'kill_multiplier'       => $killMultiplier,
            'placement_rules'       => $placementRules,
            'live_scores'           => $liveScores->values(),
            'preview'               => $standingsPayload,
            'has_submitted_results' => $match->results->isNotEmpty(),
            'live_version'          => (int) ($match->live_version ?? 0),
            'match_status'          => $match->status instanceof \BackedEnum ? $match->status->value : (string) $match->status,
        ];
    }

    /**
     * Lightweight read-only sync snapshot so stale tabs/devices can reload fresh state safely.
     *
     * @return array<string, mixed>
     */
    public function getSyncState(int $matchId): array
    {
        $match       = $this->repository->findMatchWithContext($matchId);
        $freshScores = $this->repository->getByMatch($match->id);
        $preview     = $this->buildMatchPreviewPayload($match);

        return [
            'match_status'          => $match->status instanceof \BackedEnum ? $match->status->value : (string) $match->status,
            'live_version'          => (int) ($match->live_version ?? 0),
            'has_submitted_results' => $match->results->isNotEmpty(),
            'live_scores'           => $freshScores->values(),
            'preview'               => $preview,
        ];
    }

    /**
     * Load official submitted match results into `live_match_scores` without altering official standings.
     *
     * @return array<string, mixed>
     * @throws LiveScoreException
     */
    public function loadSubmittedResults(int $matchId, int $userId, ?int $expectedVersion = null): array
    {
        /** @var array{match: GameMatch, live_scores: Collection, preview: array<string, mixed>, live_version: int, match_status: string} $result */
        $result = DB::transaction(function () use ($matchId, $userId, $expectedVersion): array {
            $match = $this->repository->findMatchWithContextForUpdate($matchId);
            $this->assertExpectedVersion($match, $expectedVersion);

            $maxPlayers = $this->resolveMaxPlayers($match);
            $submitted  = $this->repository->getCompletedMatchResults($matchId);

            if ($submitted->isEmpty()) {
                throw LiveScoreException::noSubmittedResults();
            }

            $rows = $this->mapSubmittedResultsToLiveRows($match->id, $submitted, $userId, $maxPlayers);
            $this->repository->upsertRowsForMatch($rows);

            $freshScores = $this->repository->getByMatch($match->id);
            $version     = $this->repository->bumpLiveVersion($match);
            $preview     = $this->buildMatchPreviewPayload($match);
            $status      = $match->status instanceof \BackedEnum ? $match->status->value : (string) $match->status;

            return [
                'match'        => $match,
                'live_scores'  => $freshScores,
                'preview'      => $preview,
                'live_version' => $version,
                'match_status' => $status,
            ];
        });

        $this->broadcast(
            $result['match'],
            'loaded_submitted',
            $result['preview'],
            $result['live_version'],
            $result['match_status'],
        );

        return [
            'live_scores'           => $result['live_scores']->values(),
            'preview'               => $result['preview'],
            'live_version'          => $result['live_version'],
            'match_status'          => $result['match_status'],
            'has_submitted_results' => true,
        ];
    }

    /**
     * Start or re-open live scoring for a match.
     *
     * @return array<string, mixed>
     * @throws LiveScoreException
     */
    public function startLiveScoring(int $matchId, int $userId, ?int $expectedVersion = null): array
    {
        /** @var array{match: GameMatch, live_scores: Collection, preview: array<string, mixed>, live_version: int, has_submitted_results: bool} $result */
        $result = DB::transaction(function () use ($matchId, $userId, $expectedVersion): array {
            $match = $this->repository->findMatchWithContextForUpdate($matchId);
            $this->assertExpectedVersion($match, $expectedVersion);

            $maxPlayers = $this->resolveMaxPlayers($match);
            $scores     = $this->repository->getByMatchForUpdate($matchId);

            if ($scores->isEmpty()) {
                $scores = $this->seedFromSubmittedOrRoster($match, $userId, $maxPlayers);
            } else {
                $scores = $this->syncSlottedLiveScores($match, $scores, $userId, $maxPlayers);
            }

            $this->repository->markMatchLive($match);
            $match->status = MatchStatus::Live;
            $version = $this->repository->bumpLiveVersion($match);
            $preview = $this->buildMatchPreviewPayload($match);

            return [
                'match'                 => $match,
                'live_scores'           => $scores,
                'preview'               => $preview,
                'live_version'          => $version,
                'has_submitted_results' => $match->results->isNotEmpty(),
            ];
        });

        $this->broadcast($result['match'], 'initialized', $result['preview'], $result['live_version'], MatchStatus::Live->value);

        return [
            'live_scores'           => $result['live_scores']->values(),
            'preview'               => $result['preview'],
            'live_version'          => $result['live_version'],
            'match_status'          => MatchStatus::Live->value,
            'has_submitted_results' => $result['has_submitted_results'],
        ];
    }

    /**
     * Execute a live scoring update (kill +/-, alive +/-, wipe, revive, or direct edit).
     *
     * @throws LiveScoreException
     */
    public function applyAction(LiveScoreActionDTO $dto): array
    {
        /** @var array{match: GameMatch, live_scores: Collection, preview: array<string, mixed>, live_version: int} $result */
        $result = DB::transaction(function () use ($dto): array {
            $match = $this->repository->findMatchWithContextForUpdate($dto->matchId);
            $this->assertExpectedVersion($match, $dto->expectedVersion);

            // Never allow a stale tab to silently re-open an already completed/submitted match.
            if ($match->status === MatchStatus::Completed) {
                throw LiveScoreException::alreadyCompleted((int) ($match->live_version ?? 0));
            }

            $maxPlayers = $this->resolveMaxPlayers($match);
            $allScores  = $this->repository->getByMatchForUpdate($dto->matchId);

            if ($allScores->isEmpty()) {
                $allScores = $this->seedFromSubmittedOrRoster($match, $dto->updatedBy, $maxPlayers);
            }

            /** @var LiveMatchScore|null $targetScore */
            $targetScore = $allScores->firstWhere('team_id', $dto->teamId);
            if (! $targetScore) {
                throw LiveScoreException::teamNotAssigned();
            }

            if ($match->status !== MatchStatus::Live) {
                $this->repository->markMatchLive($match);
                $match->status = MatchStatus::Live;
            }

            $attributes = $this->computeActionAttributes($targetScore, $allScores, $dto, $maxPlayers);
            $attributes['updated_by'] = $dto->updatedBy;

            $this->repository->saveTeamScore($targetScore, $attributes);

            $freshScores = $this->repository->getByMatch($match->id);
            $version     = $this->repository->bumpLiveVersion($match);
            $preview     = $this->buildMatchPreviewPayload($match);

            return [
                'match'        => $match,
                'live_scores'  => $freshScores,
                'preview'      => $preview,
                'live_version' => $version,
            ];
        });

        $this->broadcast($result['match'], $dto->action, $result['preview'], $result['live_version'], MatchStatus::Live->value);

        return [
            'live_scores'  => $result['live_scores']->values(),
            'preview'      => $result['preview'],
            'live_version' => $result['live_version'],
            'match_status' => MatchStatus::Live->value,
        ];
    }

    /**
     * Reset all live match scores back to starting state without touching official results.
     *
     * @throws LiveScoreException
     */
    public function resetLiveScores(int $matchId, int $userId, ?int $expectedVersion = null): array
    {
        /** @var array{match: GameMatch, live_scores: Collection, preview: array<string, mixed>, live_version: int, match_status: string} $result */
        $result = DB::transaction(function () use ($matchId, $userId, $expectedVersion): array {
            $match = $this->repository->findMatchWithContextForUpdate($matchId);
            $this->assertExpectedVersion($match, $expectedVersion);

            if ($match->status === MatchStatus::Completed) {
                throw LiveScoreException::alreadyCompleted((int) ($match->live_version ?? 0));
            }

            $maxPlayers = $this->resolveMaxPlayers($match);
            $scores     = $this->repository->getByMatchForUpdate($matchId);

            if ($scores->isEmpty()) {
                $this->seedMissingTeams($match, $userId, $maxPlayers);
            } else {
                $this->repository->resetMatchScores($matchId, $maxPlayers);
            }

            $freshScores = $this->repository->getByMatch($matchId);
            $version     = $this->repository->bumpLiveVersion($match);
            $preview     = $this->buildMatchPreviewPayload($match);
            $status      = $match->status instanceof \BackedEnum ? $match->status->value : (string) $match->status;

            return [
                'match'        => $match,
                'live_scores'  => $freshScores,
                'preview'      => $preview,
                'live_version' => $version,
                'match_status' => $status,
            ];
        });

        $this->broadcast($result['match'], 'reset', $result['preview'], $result['live_version'], $result['match_status']);

        return [
            'live_scores'  => $result['live_scores']->values(),
            'preview'      => $result['preview'],
            'live_version' => $result['live_version'],
            'match_status' => $result['match_status'],
        ];
    }

    /**
     * Commit live staging scores into official match_results and recalculate official 5-level leaderboards.
     *
     * @throws LiveScoreException
     */
    public function finalizeOfficialResult(int $matchId, int $userId, ?int $expectedVersion = null): void
    {
        /** @var array{match: GameMatch, preview: array<string, mixed>, live_version: int} $result */
        $result = DB::transaction(function () use ($matchId, $expectedVersion): array {
            $match = $this->repository->findMatchWithContextForUpdate($matchId);
            $this->assertExpectedVersion($match, $expectedVersion);

            if ($match->status === MatchStatus::Completed) {
                throw LiveScoreException::alreadyCompleted((int) ($match->live_version ?? 0));
            }

            $liveScores = $this->repository->getByMatchForUpdate($matchId);

            if ($liveScores->isEmpty()) {
                throw LiveScoreException::noTeamsAssigned();
            }

            $aliveTeams = $liveScores->where('is_eliminated', false);
            if ($aliveTeams->count() > 1) {
                throw LiveScoreException::unresolvedPlacements($aliveTeams->count());
            }

            $assignedRanks = $this->resolveFinalRanks($liveScores);

            $resultsPayload = [];
            foreach ($liveScores as $score) {
                $resultsPayload[] = [
                    'team_id'        => (int) $score->team_id,
                    'rank'           => $assignedRanks[(int) $score->team_id],
                    'kills'          => (int) $score->kills,
                    'bonus_points'   => (int) $score->bonus_points,
                    'penalty_points' => (int) $score->penalty_points,
                    'survival_time'  => 0,
                    'players'        => [],
                ];
            }

            $dto = SubmitMatchResultsDTO::fromArray(['results' => $resultsPayload], $matchId);

            $this->matchResultService->submitResults($dto);
            $this->repository->clearByMatch($matchId);

            $freshMatch = $this->repository->findMatchWithContext($matchId);
            $version    = $this->repository->bumpLiveVersion($freshMatch);
            $preview    = $this->buildMatchPreviewPayload($freshMatch);

            return [
                'match'        => $freshMatch,
                'preview'      => $preview,
                'live_version' => $version,
            ];
        });

        $this->broadcast($result['match'], 'finalized', $result['preview'], $result['live_version'], MatchStatus::Completed->value);
    }

    /**
     * @throws LiveScoreException
     */
    private function assertExpectedVersion(GameMatch $match, ?int $expectedVersion): void
    {
        if ($expectedVersion === null) {
            return;
        }

        $currentVersion = (int) ($match->live_version ?? 0);
        if ($expectedVersion !== $currentVersion) {
            $status = $match->status instanceof \BackedEnum ? $match->status->value : (string) $match->status;

            if ($match->status === MatchStatus::Completed) {
                throw LiveScoreException::alreadyCompleted($currentVersion);
            }

            throw LiveScoreException::staleState($currentVersion, $status);
        }
    }

    /**
     * @throws LiveScoreException
     */
    private function seedFromSubmittedOrRoster(GameMatch $match, int $userId, int $maxPlayers): Collection
    {
        $submitted = $match->relationLoaded('results') && $match->results->isNotEmpty()
            ? $match->results
            : $this->repository->getCompletedMatchResults($match->id);

        if ($submitted->isNotEmpty()) {
            $rows = $this->mapSubmittedResultsToLiveRows($match->id, $submitted, $userId, $maxPlayers);
            $this->repository->upsertRowsForMatch($rows);

            return $this->repository->getByMatch($match->id);
        }

        return $this->seedMissingTeams($match, $userId, $maxPlayers);
    }

    /**
     * @return list<array<string, mixed>>
     */
    private function mapSubmittedResultsToLiveRows(
        int $matchId,
        Collection $submittedResults,
        int $userId,
        int $maxPlayers
    ): array {
        $rows = [];
        foreach ($submittedResults as $res) {
            $rank         = (int) $res->rank;
            $isEliminated = $rank !== 1;

            $rows[] = [
                'match_id'        => $matchId,
                'team_id'         => (int) $res->team_id,
                'alive_players'   => $isEliminated ? 0 : $maxPlayers,
                'knocked_players' => 0,
                'is_eliminated'   => $isEliminated,
                'eliminated_rank' => $isEliminated ? $rank : null,
                'kills'           => (int) $res->kills,
                'bonus_points'    => (int) ($res->bonus_points ?? 0),
                'penalty_points'  => (int) ($res->penalty_points ?? 0),
                'updated_by'      => $userId,
            ];
        }

        return $rows;
    }

    /**
     * Keep `live_match_scores` strictly aligned with teams that have an assigned slot (> 0) in this match.
     *
     * @throws LiveScoreException
     */
    private function syncSlottedLiveScores(
        GameMatch $match,
        Collection $liveScores,
        int $userId,
        int $maxPlayers
    ): Collection {
        $slottedTeams = $this->resolveSlottedTeams($match);

        if ($slottedTeams->isEmpty()) {
            if ($liveScores->isNotEmpty()) {
                $this->repository->clearByMatch($match->id);
            }

            throw LiveScoreException::noTeamsAssigned();
        }

        $slottedIds = $slottedTeams->pluck('id')->map(static fn ($id): int => (int) $id)->all();

        $hasUnassignedRows = $liveScores->contains(
            static fn (LiveMatchScore $score): bool => ! in_array((int) $score->team_id, $slottedIds, true)
        );

        if ($hasUnassignedRows) {
            $this->repository->pruneUnassignedTeams($match->id, $slottedIds);
            $liveScores = $liveScores->whereIn('team_id', $slottedIds)->values();
        }

        $existingIds = $liveScores->pluck('team_id')->map(static fn ($id): int => (int) $id)->all();

        if ($liveScores->isEmpty() || count(array_diff($slottedIds, $existingIds)) > 0) {
            return $this->seedMissingTeams($match, $userId, $maxPlayers);
        }

        return $liveScores;
    }

    private function resolveSlottedTeams(GameMatch $match): Collection
    {
        return $match->teams
            ->filter(static fn ($team): bool => $team->pivot?->slot !== null && (int) $team->pivot->slot > 0)
            ->sortBy(static fn ($team): int => (int) ($team->pivot?->slot ?? PHP_INT_MAX))
            ->values();
    }

    /**
     * @throws LiveScoreException
     */
    private function seedMissingTeams(GameMatch $match, int $userId, int $maxPlayers): Collection
    {
        $roster = $this->resolveSlottedTeams($match);

        if ($roster->isEmpty()) {
            throw LiveScoreException::noTeamsAssigned();
        }

        $rows = [];
        foreach ($roster as $team) {
            $rows[] = [
                'match_id'        => $match->id,
                'team_id'         => $team->id,
                'alive_players'   => $maxPlayers,
                'knocked_players' => 0,
                'is_eliminated'   => false,
                'eliminated_rank' => null,
                'kills'           => 0,
                'bonus_points'    => 0,
                'penalty_points'  => 0,
                'updated_by'      => $userId,
            ];
        }

        $this->repository->seedMissingTeams($match->id, $rows);

        return $this->repository->getByMatch($match->id);
    }

    /**
     * @return array<string, mixed>
     */
    private function computeActionAttributes(
        LiveMatchScore $score,
        Collection $allScores,
        LiveScoreActionDTO $dto,
        int $maxPlayers
    ): array {
        return match ($dto->action) {
            'kill_plus' => [
                'kills' => $score->kills + 1,
            ],
            'kill_minus' => [
                'kills' => max(0, $score->kills - 1),
            ],
            'alive_minus' => $this->handleAliveDecrease($score, $allScores),
            'alive_plus' => $this->handleAliveIncrease($score, $maxPlayers),
            'knock_plus' => [
                'knocked_players' => $score->is_eliminated
                    ? 0
                    : min(max(0, $score->alive_players - 1), (int) ($score->knocked_players ?? 0) + 1),
            ],
            'knock_minus' => [
                'knocked_players' => max(0, (int) ($score->knocked_players ?? 0) - 1),
            ],
            'wipe' => $this->handleWipe($score, $allScores),
            'revive' => [
                'alive_players'   => max(1, $score->alive_players),
                'knocked_players' => 0,
                'is_eliminated'   => false,
                'eliminated_rank' => null,
            ],
            'set_values' => $this->handleExplicitValues($score, $allScores, $dto, $maxPlayers),
            default => [],
        };
    }

    /** @return array<string, mixed> */
    private function handleWipe(LiveMatchScore $score, Collection $allScores): array
    {
        $this->assertNotLastSurvivor($score, $allScores);

        return [
            'alive_players'   => 0,
            'knocked_players' => 0,
            'is_eliminated'   => true,
            'eliminated_rank' => $score->eliminated_rank ?? $this->nextEliminatedRank($allScores),
        ];
    }

    /** @return array<string, mixed> */
    private function handleAliveDecrease(LiveMatchScore $score, Collection $allScores): array
    {
        $newAlive = max(0, $score->alive_players - 1);
        if ($newAlive === 0) {
            $this->assertNotLastSurvivor($score, $allScores);

            return [
                'alive_players'   => 0,
                'knocked_players' => 0,
                'is_eliminated'   => true,
                'eliminated_rank' => $score->eliminated_rank ?? $this->nextEliminatedRank($allScores),
            ];
        }

        return [
            'alive_players'   => $newAlive,
            'knocked_players' => min(max(0, $newAlive - 1), (int) ($score->knocked_players ?? 0)),
        ];
    }

    /** @return array<string, mixed> */
    private function handleAliveIncrease(LiveMatchScore $score, int $maxPlayers): array
    {
        $newAlive = min($maxPlayers, $score->alive_players + 1);

        return [
            'alive_players'   => $newAlive,
            'knocked_players' => min(max(0, $newAlive - 1), (int) ($score->knocked_players ?? 0)),
            'is_eliminated'   => false,
            'eliminated_rank' => null,
        ];
    }

    /** @return array<string, mixed> */
    private function handleExplicitValues(
        LiveMatchScore $score,
        Collection $allScores,
        LiveScoreActionDTO $dto,
        int $maxPlayers
    ): array {
        $alive        = $dto->alivePlayers !== null ? max(0, min($maxPlayers, $dto->alivePlayers)) : $score->alive_players;
        $isEliminated = $dto->isEliminated ?? ($alive === 0);
        $elimRank     = $score->eliminated_rank;
        $knocked      = $dto->knockedPlayers !== null ? max(0, $dto->knockedPlayers) : (int) ($score->knocked_players ?? 0);

        if (! $isEliminated) {
            $elimRank = null;
            $alive    = max(1, $alive);
            $knocked  = min(max(0, $alive - 1), $knocked);
        } else {
            $this->assertNotLastSurvivor($score, $allScores);

            $knocked = 0;
            if ($dto->eliminatedRank !== null) {
                $elimRank = max(1, $dto->eliminatedRank);
            } elseif ($elimRank === null) {
                $elimRank = $this->nextEliminatedRank($allScores);
            }
        }

        return [
            'kills'           => $dto->kills !== null ? max(0, $dto->kills) : $score->kills,
            'alive_players'   => $isEliminated ? 0 : $alive,
            'knocked_players' => $knocked,
            'is_eliminated'   => $isEliminated,
            'eliminated_rank' => $elimRank,
            'bonus_points'    => $dto->bonusPoints ?? $score->bonus_points,
            'penalty_points'  => $dto->penaltyPoints ?? $score->penalty_points,
        ];
    }

    /**
     * Prevent eliminating the last remaining alive squad (#1 WWCD winner).
     *
     * @throws LiveScoreException
     */
    private function assertNotLastSurvivor(LiveMatchScore $score, Collection $allScores): void
    {
        if ($score->is_eliminated) {
            return;
        }

        $aliveCount = $allScores->where('is_eliminated', false)->count();
        if ($aliveCount <= 1) {
            throw LiveScoreException::cannotWipeLastSurvivor();
        }
    }

    private function nextEliminatedRank(Collection $allScores): int
    {
        $totalTeams = $allScores->count();
        $usedRanks  = $allScores
            ->where('is_eliminated', true)
            ->pluck('eliminated_rank')
            ->filter()
            ->map(static fn ($r): int => (int) $r)
            ->all();

        for ($rank = $totalTeams; $rank >= 1; $rank--) {
            if (! in_array($rank, $usedRanks, true)) {
                return $rank;
            }
        }

        return 1;
    }

    /** @return array<int, int> */
    private function resolveFinalRanks(Collection $liveScores): array
    {
        $total     = $liveScores->count();
        $assigned  = [];
        $usedRanks = [];

        foreach ($liveScores as $score) {
            if ($score->is_eliminated && $score->eliminated_rank !== null) {
                $assigned[(int) $score->team_id] = (int) $score->eliminated_rank;
                $usedRanks[] = (int) $score->eliminated_rank;
            }
        }

        $nextAvailable = 1;
        foreach ($liveScores as $score) {
            $tid = (int) $score->team_id;
            if (isset($assigned[$tid])) {
                continue;
            }

            while (in_array($nextAvailable, $usedRanks, true) && $nextAvailable <= $total) {
                $nextAvailable++;
            }

            $assigned[$tid] = $nextAvailable;
            $usedRanks[]    = $nextAvailable;
        }

        return $assigned;
    }

    /** @return array<string, mixed> */
    private function buildMatchPreviewPayload(GameMatch $match): array
    {
        if ($match->isScrimMatch()) {
            $series = $match->scrimSession?->series;
            if (! $series) {
                return [];
            }

            return $this->liveLeaderboardService->getScrimScopeStandings(
                $series,
                ObsLeaderboardScope::Match,
                $match->id
            );
        }

        return $this->liveLeaderboardService->getScopeStandings(
            $match->group->round->stage->tournament,
            ObsLeaderboardScope::Match,
            $match->id
        );
    }

    private function resolveMaxPlayers(GameMatch $match): int
    {
        $mode = $match->isScrimMatch()
            ? ($match->scrimSession?->series?->mode?->value ?? 'squad')
            : ($match->group?->round?->stage?->tournament?->mode?->value ?? 'squad');

        return match ($mode) {
            'solo' => 1,
            'duo'  => 2,
            default => 4,
        };
    }

    /** @param array<string, mixed>|null $preview */
    private function broadcast(
        GameMatch $match,
        string $action,
        ?array $preview = null,
        int $liveVersion = 0,
        string $matchStatus = '',
    ): void {
        $isScrim = $match->isScrimMatch();

        $event = new LiveScoreUpdated(
            tournamentId:   $isScrim ? 0 : (int) ($match->group?->round?->stage?->tournament_id ?? 0),
            stageId:        $isScrim ? 0 : (int) ($match->group?->round?->stage_id ?? 0),
            roundId:        $isScrim ? 0 : (int) ($match->group?->round_id ?? 0),
            groupId:        $isScrim ? 0 : (int) ($match->group_id ?? 0),
            matchId:        (int) $match->id,
            action:         $action,
            matchPayload:   $preview,
            scrimSeriesId:  $isScrim && $match->scrimSession?->scrim_series_id !== null
                ? (int) $match->scrimSession->scrim_series_id
                : null,
            scrimSessionId: $isScrim ? (int) ($match->scrim_session_id ?? 0) : 0,
            liveVersion:    $liveVersion,
            matchStatus:    $matchStatus !== ''
                ? $matchStatus
                : ($match->status instanceof \BackedEnum ? $match->status->value : (string) $match->status),
        );

        $dispatch = static function () use ($event, $match, $action): void {
            try {
                broadcast($event);
            } catch (Throwable $e) {
                Log::warning('Failed to broadcast live score update to Pusher', [
                    'match_id' => $match->id,
                    'action'   => $action,
                    'error'    => $e->getMessage(),
                ]);
            }
        };

        if (app()->runningUnitTests()) {
            $dispatch();
            return;
        }

        app()->terminating($dispatch);
    }
}

