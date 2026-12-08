<?php

declare(strict_types=1);

namespace App\Repositories\Contracts;

use App\DTOs\CreateMatchDTO;
use App\Models\GameMatch;
use Illuminate\Database\Eloquent\Collection;

interface MatchRepositoryInterface
{
    public function create(CreateMatchDTO $dto): GameMatch;

    public function nextMatchNumber(int $groupId): int;

    public function getByGroup(int $groupId, ?string $status = null): Collection;

    public function findById(int $matchId): GameMatch;

    public function findWithResultRelations(int $matchId): GameMatch;

    public function update(GameMatch $match, array $data): GameMatch;

    public function delete(GameMatch $match): void;

    public function addTeam(GameMatch $match, int $teamId, ?int $slot, ?string $lane): void;

    public function hasTeamResults(int $matchId, int $teamId): bool;

    public function removeTeam(GameMatch $match, int $teamId): void;

    /**
     * @return array{scheduled: int, live: int, completed: int, cancelled: int}
     */
    public function countByOrganizerGroupedByStatus(int $organizerId): array;

    public function getActionableByOrganizer(int $organizerId, int $limit = 5): Collection;
}
