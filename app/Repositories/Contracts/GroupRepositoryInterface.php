<?php

declare(strict_types=1);

namespace App\Repositories\Contracts;

use App\DTOs\CreateGroupDTO;
use App\Models\Group;
use Illuminate\Pagination\LengthAwarePaginator;

interface GroupRepositoryInterface
{
    public function create(CreateGroupDTO $dto): Group;

    public function nextDisplayOrder(int $roundId): int;

    public function getByRound(int $roundId, int $perPage = 15): LengthAwarePaginator;

    public function findById(int $groupId): Group;

    public function update(Group $group, array $data): Group;

    public function delete(Group $group): void;

    public function addTeam(Group $group, int $teamId, ?int $seed): void;

    public function updateTeamSeed(Group $group, int $teamId, int $seed): void;

    public function hasTeam(Group $group, int $teamId): bool;

    public function hasMatchResultsForTeam(int $groupId, int $teamId): bool;

    public function hasMatchResults(int $groupId): bool;

    public function removeTeam(Group $group, int $teamId): void;

    public function clearTeams(Group $group): int;

    /**
     * First group placement per team for a tournament (earliest stage/round).
     *
     * @return array<int, array{group_name: string, stage_order: int, round_number: int, seed: ?int}>
     */
    public function firstAssignmentsByTeamForTournament(int $tournamentId): array;
}
