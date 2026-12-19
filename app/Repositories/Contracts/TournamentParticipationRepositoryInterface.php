<?php

declare(strict_types=1);

namespace App\Repositories\Contracts;

use App\Enums\ParticipationRequestStatusEnum;
use App\Models\TournamentParticipationRequest;
use Illuminate\Database\Eloquent\Collection;

interface TournamentParticipationRepositoryInterface
{
    public function findByIdOrFail(int $id): TournamentParticipationRequest;

    public function findByReferenceInTournament(int $tournamentId, string $referenceCode): ?TournamentParticipationRequest;

    public function existsByReferenceCode(string $referenceCode): bool;

    public function getByTournament(int $tournamentId): Collection;

    public function getByOrganizer(int $organizerId, ?int $tournamentId = null): Collection;

    public function getPendingByOrganizer(int $organizerId, int $limit = 5): Collection;

    public function getByUser(int $userId): Collection;

    public function countPendingByOrganizer(int $organizerId): int;

    public function existsPendingTeamName(int $tournamentId, string $teamName): bool;

    public function existsPendingByUser(int $tournamentId, int $userId): bool;

    public function findConflictingGameUids(int $tournamentId, array $gameUids, ?int $excludeRequestId = null): array;

    public function create(array $attributes): TournamentParticipationRequest;

    public function markReviewed(
        TournamentParticipationRequest $request,
        ParticipationRequestStatusEnum $status,
        int $reviewerId,
        ?int $approvedTeamId = null,
        ?string $rejectionReason = null,
    ): TournamentParticipationRequest;
}

