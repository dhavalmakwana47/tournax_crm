<?php

declare(strict_types=1);

namespace App\Repositories\Contracts;

use App\Enums\ObsLeaderboardScope;
use App\Models\GameMatch;
use App\Models\Group;
use App\Models\LiveMatchScore;
use App\Models\PointSystem;
use App\Models\Round;
use App\Models\ScrimSeries;
use App\Models\ScrimSession;
use App\Models\Stage;
use App\Models\Tournament;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Collection as SupportCollection;

interface LiveMatchScoreRepositoryInterface
{
    public function findMatchWithContext(int $matchId): GameMatch;

    public function findMatchWithContextForUpdate(int $matchId): GameMatch;

    public function getByMatchForUpdate(int $matchId): Collection;

    public function bumpLiveVersion(GameMatch $match): int;

    public function getDefaultPointSystem(): ?PointSystem;

    public function ensureTournamentObsToken(Tournament $tournament): string;

    public function ensureScrimObsToken(ScrimSeries $series): string;

    public function findTournamentByObsToken(string $token): ?Tournament;

    public function findScrimSeriesByObsToken(string $token): ?ScrimSeries;

    public function findMatchInTournament(int $tournamentId, int $matchId): ?GameMatch;

    public function findMatchInScrimSeries(int $seriesId, int $matchId): ?GameMatch;

    public function findScrimSessionInSeries(int $seriesId, int $sessionId): ?ScrimSession;

    public function loadScrimSessionsForLiveScorer(ScrimSeries $series, int $sessionId): ScrimSeries;

    public function findGroupInTournament(int $tournamentId, int $groupId): ?Group;

    public function findRoundInTournament(int $tournamentId, int $roundId): ?Round;

    public function findStageInTournament(int $tournamentId, int $stageId): ?Stage;

    public function getByMatch(int $matchId): Collection;

    public function seedMissingTeams(int $matchId, array $rows): void;

    public function upsertRowsForMatch(array $rows): void;

    public function saveTeamScore(LiveMatchScore $score, array $attributes): LiveMatchScore;

    public function markMatchLive(GameMatch $match): void;

    public function resetMatchScores(int $matchId, int $defaultAlivePlayers): void;

    public function clearByMatch(int $matchId): void;

    /** @param list<int> $allowedTeamIds */
    public function pruneUnassignedTeams(int $matchId, array $allowedTeamIds): void;

    public function getCompletedResultsForScope(
        int $tournamentId,
        ObsLeaderboardScope $scope,
        int $targetId,
        ?int $activeMatchId = null
    ): SupportCollection;

    public function getCompletedMatchResults(int $matchId): Collection;

    public function getLiveMatchesForScope(int $tournamentId, ObsLeaderboardScope $scope, int $targetId): Collection;

    public function getTeamsInScope(int $tournamentId, ObsLeaderboardScope $scope, int $targetId): Collection;

    public function getCompletedResultsForScrimSession(int $sessionId, ?int $activeMatchId = null): SupportCollection;

    public function getLiveMatchesForScrimSession(int $sessionId): Collection;

    public function getTeamsInScrimSession(int $sessionId): Collection;
}

