<?php

declare(strict_types=1);

namespace App\Repositories\Contracts;

use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;

interface PlayerMatchesRepositoryInterface
{
    /**
     * @return array<int, int>
     */
    public function getTeamIdsForUser(int $userId): array;

    /**
     * @param  array<int, int>  $teamIds
     */
    public function getMatchesForTeams(array $teamIds, int $limit = 60): Collection;

    /**
     * Matches with a schedule/start/end (or scrim start) falling inside the window.
     *
     * @param  array<int, int>  $teamIds
     */
    public function getMatchesForTeamsBetween(array $teamIds, string $fromDate, string $toDate): Collection;

    /**
     * Matches without any usable schedule timestamp (calendar TBD strip).
     *
     * @param  array<int, int>  $teamIds
     */
    public function paginateUnscheduledMatchesForTeams(
        array $teamIds,
        int $page = 1,
        int $perPage = 10,
    ): LengthAwarePaginator;

    /**
     * @param  array<int, int>  $teamIds
     */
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
    ): LengthAwarePaginator;

    /**
     * @param  array<int, int>  $teamIds
     * @return array{live: int, upcoming: int, completed: int, total: int}
     */
    public function countMatchesByStatusForTeams(
        array $teamIds,
        string $type = 'all',
        ?int $gameId = null,
        string $action = 'all',
        string $search = '',
        ?int $tournamentId = null,
    ): array;

    /**
     * @param  array<int, int>  $teamIds
     * @return list<array{id: int, name: string}>
     */
    public function getGameOptionsForTeams(array $teamIds): array;

    /**
     * @param  array<int, int>  $groupIds
     * @param  array<int, int>  $teamIds
     */
    public function getGroupStandingsForTeams(array $groupIds, array $teamIds): Collection;

    /**
     * @param  array<int, int>  $tournamentIds
     * @param  array<int, int>  $teamIds
     */
    public function getTournamentEntriesForTeams(array $tournamentIds, array $teamIds): Collection;

    public function countLiveMatchesForUser(int $userId): int;
}
