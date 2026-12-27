<?php

declare(strict_types=1);

namespace App\Repositories\Contracts;

use App\DTOs\CreateTournamentDTO;
use App\DTOs\OrganizerTournamentFilterDTO;
use App\DTOs\UpdateTournamentDTO;
use App\Enums\TournamentStatus;
use App\Models\Stage;
use App\Models\Tournament;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Pagination\LengthAwarePaginator;

interface TournamentRepositoryInterface
{
    public function create(CreateTournamentDTO $dto): Tournament;

    public function paginateByUser(int $userId, int $perPage, ?string $status = null, array $with = []): LengthAwarePaginator;

    /**
     * @param  array<string>  $with
     */
    public function paginateOrganizerFiltered(
        int $userId,
        int $perPage,
        OrganizerTournamentFilterDTO $filters,
        array $with = [],
    ): LengthAwarePaginator;

    public function paginatePublic(
        int $perPage,
        ?string $status = null,
        ?string $search = null,
        ?int $gameId = null,
        ?bool $registrationOpen = null,
        ?int $participatedUserId = null,
    ): LengthAwarePaginator;

    /**
     * @param  array<string>  $allowedStatuses
     */
    public function paginatePublicShowcase(
        int $perPage,
        array $allowedStatuses,
        ?string $status = null,
        ?string $search = null,
        ?int $gameId = null,
    ): LengthAwarePaginator;

    /**
     * @param  array<string>  $allowedStatuses
     * @return array<string, int>
     */
    public function countPublicByStatus(array $allowedStatuses): array;

    /**
     * @param  array<string>  $allowedStatuses
     */
    public function findPublicShowcaseBySlug(string $slug, array $allowedStatuses): Tournament;

    /**
     * @param  array<string>  $allowedStatuses
     */
    public function findPublicShowcaseById(int $id, array $allowedStatuses): Tournament;

    /**
     * @param  array<string>  $allowedStatuses
     * @return Collection<int, Tournament>
     */
    public function getRecentPublicShowcase(array $allowedStatuses, int $limit): Collection;

    /**
     * @param  array<string>  $allowedStatuses
     */
    public function findPublicStageDetails(string $slug, int $stageId, array $allowedStatuses): Stage;

    public function paginateParticipated(int $userId, int $perPage, ?string $status = null): LengthAwarePaginator;

    public function findById(int $id): Tournament;

    /**
     * @return Collection<int, Tournament>
     */
    public function listOwnedNameIndex(int $organizerId): Collection;

    public function findOwnedById(int $organizerId, int $tournamentId): ?Tournament;

    public function findPublicRegistrationBySlug(string $slug): Tournament;

    public function findPublicRegistrationById(int $tournamentId): Tournament;

    public function lockForRegistration(int $tournamentId): Tournament;

    public function countRegisteredTeams(int $tournamentId): int;

    public function update(Tournament $tournament, UpdateTournamentDTO $dto): Tournament;

    public function updateStatus(Tournament $tournament, TournamentStatus $status): Tournament;

    /**
     * @param  array<string>|null  $statuses
     */
    public function countByUser(int $userId, ?array $statuses = null): int;

    /**
     * @return array{draft: int, published: int, live: int, completed: int}
     */
    public function countByUserGroupedByStatus(int $userId): array;

    public function getByUserWithRegistrationMeta(int $userId): Collection;

    public function adminDatatableQuery(?string $status = null, ?int $gameId = null): Builder;

    /**
     * @return array{all: int, draft: int, published: int, live: int, completed: int}
     */
    public function countAllGroupedByStatus(): array;

    /**
     * @param  array<string>  $allowedStatuses
     */
    public function getPublicForSitemap(array $allowedStatuses): Collection;

    public function delete(Tournament $tournament): void;
}
