<?php

declare(strict_types=1);

namespace App\Repositories\Contracts;

use Illuminate\Database\Eloquent\Collection;

interface MatchResultRepositoryInterface
{
    /**
     * Save/Overwrite results for a match.
     *
     * @param int $matchId
     * @param array $teamResults
     * @param array $playerResults
     * @return void
     */
    public function saveResults(int $matchId, array $teamResults, array $playerResults): void;

    /**
     * Delete all results for a match.
     *
     * @param int $matchId
     * @return void
     */
    public function deleteResults(int $matchId): void;

    /**
     * Get all results for a match ordered by rank.
     *
     * @param int $matchId
     * @return Collection
     */
    public function getResultsByMatch(int $matchId): Collection;
}
