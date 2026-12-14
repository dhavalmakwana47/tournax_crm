<?php

declare(strict_types=1);

namespace App\Repositories\Contracts;

use App\Models\GameMatch;
use App\Models\MatchResultSubmission;
use Illuminate\Support\Collection;

interface MatchResultSubmissionRepositoryInterface
{
    public function findByIdWithRelations(int $submissionId): MatchResultSubmission;

    public function findMatchForSubmission(int $matchId): GameMatch;

    /**
     * @param  array<string, mixed>  $data
     */
    public function create(array $data): MatchResultSubmission;

    /**
     * @param  array<string, mixed>  $data
     */
    public function update(MatchResultSubmission $submission, array $data): MatchResultSubmission;

    public function userCanSubmitForTeam(int $userId, int $teamId, ?int $tournamentId): bool;

    public function teamIsAssignedToMatch(GameMatch $match, int $teamId): bool;

    public function countPendingDisputesForTeamInMatch(int $matchId, int $teamId): int;

    /**
     * @return Collection<int, MatchResultSubmission>
     */
    public function getForMatch(int $matchId): Collection;
}

