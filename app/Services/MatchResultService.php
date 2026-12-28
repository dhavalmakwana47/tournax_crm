<?php

declare(strict_types=1);

namespace App\Services;

use App\DTOs\SubmitMatchResultsDTO;
use App\Events\LiveScoreUpdated;
use App\Exceptions\MatchException;
use App\Models\GameMatch;
use App\Models\Player;
use App\Models\PointSystem;
use App\Repositories\Contracts\MatchResultRepositoryInterface;
use App\Services\Scrim\ScrimResultService;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\Log;
use Throwable;

class MatchResultService
{
    public function __construct(
        private readonly MatchResultRepositoryInterface $repository,
        private readonly LeaderboardService $leaderboardService,
        private readonly ScrimResultService $scrimResultService,
    ) {}

    /**
     * Submit and calculate results for a match.
     */
    public function submitResults(SubmitMatchResultsDTO $dto): void
    {
        $match = GameMatch::with(['group.round.stage', 'groups', 'scrimSession.series'])->findOrFail($dto->matchId);

        // 1. Validate team assignments in the match slots
        $slottedTeamIds = $match->teams()
            ->wherePivotNotNull('slot')
            ->wherePivot('slot', '>', 0)
            ->pluck('teams.id')
            ->map(static fn ($id): int => (int) $id)
            ->all();

        if ($slottedTeamIds === []) {
            throw new MatchException('No squads have a slot assigned in this match yet. Assign slots first.', 400);
        }

        // Slotted squads may come from sibling lobby groups in the same round
        // (multi-group / round-robin style matches). Slot membership is enough.
        foreach ($dto->results as $teamResultDto) {
            if (! in_array($teamResultDto->teamId, $slottedTeamIds, true)) {
                throw new MatchException('Only squads with an assigned slot in this match can have results submitted.', 400);
            }

            // 2. Validate player assignments to teams and player kill totals
            $teamPlayerIds = Player::where('team_id', $teamResultDto->teamId)
                ->pluck('id')
                ->map(static fn ($id): int => (int) $id)
                ->all();
            $seenPlayerIds  = [];
            $playerKillsSum = 0;

            foreach ($teamResultDto->players as $playerResultDto) {
                if (! in_array($playerResultDto->playerId, $teamPlayerIds, true)) {
                    throw new MatchException("Player ID {$playerResultDto->playerId} does not belong to team ID {$teamResultDto->teamId}.", 400);
                }

                if (in_array($playerResultDto->playerId, $seenPlayerIds, true)) {
                    throw new MatchException("Duplicate player ID {$playerResultDto->playerId} is not allowed for team ID {$teamResultDto->teamId}.", 422);
                }

                $seenPlayerIds[] = $playerResultDto->playerId;
                $playerKillsSum += $playerResultDto->kills;
            }

            if ($playerKillsSum > $teamResultDto->kills) {
                throw new MatchException(
                    "Total player kills ({$playerKillsSum}) cannot exceed squad kills ({$teamResultDto->kills}).",
                    422
                );
            }
        }

        // 3. Retrieve point system
        $pointSystem = null;
        if ($match->isScrimMatch()) {
            $pointSystem = $this->scrimResultService->resolvePointSystem($match);
        } elseif ($match->group_id) {
            $pointSystem = PointSystem::with('rules')
                ->where('group_id', $match->group_id)
                ->where('status', true)
                ->first();
        }

        if (! $pointSystem) {
            $pointSystem = PointSystem::with('rules')
                ->whereNull('group_id')
                ->where('is_default', true)
                ->where('status', true)
                ->first();
        }

        $killMultiplier = $pointSystem ? (float) $pointSystem->kill_point : 1.00;

        $placementRules = [];
        if ($pointSystem) {
            foreach ($pointSystem->rules as $rule) {
                $placementRules[(int) $rule->placement] = (float) $rule->placement_points;
            }
        }

        // 4. Calculate points for team and player results
        $teamResultsData   = [];
        $playerResultsData = [];

        foreach ($dto->results as $teamResultDto) {
            $rank            = $teamResultDto->rank;
            $placementPoints = isset($placementRules[$rank]) ? $placementRules[$rank] : 0.0;
            $teamKills       = $teamResultDto->kills;
            $killPoints      = $teamKills * $killMultiplier;

            $bonusPoints   = $teamResultDto->bonusPoints;
            $penaltyPoints = $teamResultDto->penaltyPoints;
            $totalPoints   = $placementPoints + $killPoints + $bonusPoints - $penaltyPoints;

            $teamResultsData[] = [
                'match_id'         => $match->id,
                'team_id'          => $teamResultDto->teamId,
                'rank'             => $rank,
                'placement_points' => (int) round($placementPoints),
                'kill_points'      => (int) round($killPoints),
                'bonus_points'     => $bonusPoints,
                'penalty_points'   => $penaltyPoints,
                'total_points'     => (int) round($totalPoints),
                'kills'            => $teamKills,
                'survival_time'    => $teamResultDto->survivalTime,
            ];

            foreach ($teamResultDto->players as $playerResultDto) {
                $playerResultsData[] = [
                    'match_id'      => $match->id,
                    'team_id'       => $teamResultDto->teamId,
                    'player_id'     => $playerResultDto->playerId,
                    'kills'         => $playerResultDto->kills,
                    'assists'       => $playerResultDto->assists,
                    'damage'        => $playerResultDto->damage,
                    'headshots'     => $playerResultDto->headshots,
                    'revives'       => $playerResultDto->revives,
                    'healing'       => $playerResultDto->healing,
                    'survival_time' => $playerResultDto->survivalTime,
                    'finishes'      => $playerResultDto->finishes,
                ];
            }
        }

        // 5. Persist calculated results
        $this->repository->saveResults($match->id, $teamResultsData, $playerResultsData);

        // Bump optimistic lock version so any open Live Scorer tab detects official submissions immediately.
        GameMatch::query()->whereKey($match->id)->increment('live_version');
        $freshMatch = $match->fresh(['group.round.stage', 'groups', 'scrimSession.series']) ?? $match;

        // 6. Recalculate standings (all linked lobby groups for round-robin matches)
        if ($freshMatch->isScrimMatch()) {
            $this->scrimResultService->maybeFinalizeAfterMatch($freshMatch);
            $this->broadcastOfficialLeaderboardChange($freshMatch);
        } elseif ($freshMatch->isTournamentMatch() && $freshMatch->group) {
            $this->recalculateTournamentStandings($freshMatch);
            $this->broadcastOfficialLeaderboardChange($freshMatch);
        }
    }

    /**
     * Delete results of a match.
     */
    public function deleteResults(int $matchId): void
    {
        $match = GameMatch::with(['group.round.stage', 'groups', 'scrimSession.series'])->findOrFail($matchId);

        $this->repository->deleteResults($matchId);
        GameMatch::query()->whereKey($match->id)->increment('live_version');

        if ($match->isScrimMatch()) {
            if ($match->status === \App\Enums\MatchStatus::Completed) {
                $match->update([
                    'status' => \App\Enums\MatchStatus::Scheduled,
                    'ended_at' => null,
                ]);
            }

            $freshScrimMatch = $match->fresh(['scrimSession.series']) ?? $match;
            $this->scrimResultService->rebuildStandingsAfterResultsChange($freshScrimMatch);
            $this->broadcastOfficialLeaderboardChange($freshScrimMatch);

            return;
        }

        $freshMatch = $match->fresh(['group.round.stage', 'groups']) ?? $match;
        if ($freshMatch->isTournamentMatch() && $freshMatch->group) {
            $this->recalculateTournamentStandings($freshMatch);
            $this->broadcastOfficialLeaderboardChange($freshMatch);
        }
    }

    private function recalculateTournamentStandings(GameMatch $match): void
    {
        $match->loadMissing(['group.round.stage', 'groups']);

        $roundId = (int) $match->group->round_id;
        $stageId = (int) $match->group->round->stage_id;
        $tournamentId = (int) $match->group->round->stage->tournament_id;

        $groupIds = $match->groups
            ->pluck('id')
            ->map(static fn ($id): int => (int) $id)
            ->all();

        if ($groupIds === [] && $match->group_id !== null) {
            $groupIds = [(int) $match->group_id];
        }

        $scopes = array_map(
            static fn (int $groupId): array => [
                'group_id' => $groupId,
                'round_id' => $roundId,
                'stage_id' => $stageId,
                'tournament_id' => $tournamentId,
            ],
            array_values(array_unique($groupIds)),
        );

        if ($scopes === []) {
            return;
        }

        $this->leaderboardService->recalculateScopes($scopes);
    }

    /**
     * Fetch results for a match.
     */
    public function getResults(int $matchId): Collection
    {
        return $this->repository->getResultsByMatch($matchId);
    }

    private function broadcastOfficialLeaderboardChange(GameMatch $match): void
    {
        $isScrim = $match->isScrimMatch();
        if (! $isScrim && (! $match->isTournamentMatch() || $match->group === null)) {
            return;
        }

        $status = $match->status instanceof \BackedEnum ? $match->status->value : (string) $match->status;

        $event = new LiveScoreUpdated(
            tournamentId:   $isScrim ? 0 : (int) $match->group->round->stage->tournament_id,
            stageId:        $isScrim ? 0 : (int) $match->group->round->stage_id,
            roundId:        $isScrim ? 0 : (int) $match->group->round_id,
            groupId:        $isScrim ? 0 : (int) $match->group_id,
            matchId:        (int) $match->id,
            action:         'official_updated',
            matchPayload:   null,
            scrimSeriesId:  $isScrim && $match->scrimSession?->scrim_series_id !== null
                ? (int) $match->scrimSession->scrim_series_id
                : null,
            scrimSessionId: $isScrim ? (int) ($match->scrim_session_id ?? 0) : 0,
            liveVersion:    (int) ($match->live_version ?? 0),
            matchStatus:    $status,
        );

        $dispatch = static function () use ($event, $match): void {
            try {
                broadcast($event);
            } catch (Throwable $e) {
                Log::warning('Failed to broadcast official leaderboard update', [
                    'match_id' => $match->id,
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
