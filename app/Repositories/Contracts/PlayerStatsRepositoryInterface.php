<?php

declare(strict_types=1);

namespace App\Repositories\Contracts;

use App\DTOs\Player\UpsertGameProfileDTO;
use App\Models\PlayerGameProfile;
use App\Models\User;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;

interface PlayerStatsRepositoryInterface
{
    public function getPlayerSlotsForUser(int $userId): Collection;

    /**
     * @param  array<int, int>  $playerIds
     * @param  array<int, int>  $teamIds
     * @return array{
     *   total_matches: int,
     *   total_kills: int,
     *   total_damage: int,
     *   total_assists: int,
     *   total_headshots: int,
     *   chicken_dinners: int,
     *   avg_placement: ?float,
     *   mvp_count: int,
     *   best_tournament_finish: ?int
     * }
     */
    public function getCareerTelemetry(array $playerIds, array $teamIds): array;

    /**
     * @param  array<int, int>  $teamIds
     */
    public function getTournamentBreakdown(array $teamIds): Collection;

    /**
     * @param  array<int, int>  $teamIds
     */
    public function paginateTournamentBreakdown(array $teamIds, int $page = 1, int $perPage = 10): LengthAwarePaginator;

    /**
     * @param  array<int, int>  $playerIds
     */
    public function getRecentPlayerMatchHistory(array $playerIds, int $limit = 15): Collection;

    /**
     * @param  array<int, int>  $playerIds
     */
    public function paginatePlayerMatchHistory(array $playerIds, int $page = 1, int $perPage = 10): LengthAwarePaginator;

    /**
     * @param  array<int, int>  $matchIds
     * @param  array<int, int>  $teamIds
     */
    public function getTeamMatchResults(array $matchIds, array $teamIds): Collection;

    /**
     * @param  array<int, int>  $playerIds
     * @param  array<int, int>  $teamIds
     */
    public function getAwardsForUser(array $playerIds, array $teamIds): Collection;

    /**
     * @param  array<int, int>  $playerIds
     * @param  array<int, int>  $teamIds
     */
    public function paginateAwardsForUser(array $playerIds, array $teamIds, int $page = 1, int $perPage = 10): LengthAwarePaginator;

    public function getGameProfilesForUser(int $userId): Collection;

    public function getActiveGames(): Collection;

    public function upsertGameProfile(int $userId, UpsertGameProfileDTO $dto): PlayerGameProfile;

    public function deleteGameProfile(int $userId, int $profileId): void;

    public function findPublicPlayerByUsername(string $username): ?User;

    /**
     * @return Collection<int, User>
     */
    public function getPublicPlayerResumesForSitemap(int $limit = 500): Collection;
}

