<?php

declare(strict_types=1);

namespace App\Services;

use App\DTOs\CreateTournamentDTO;
use App\DTOs\OrganizerTournamentFilterDTO;
use App\DTOs\UpdateTournamentDTO;
use App\Enums\TournamentStatus;
use App\Models\Tournament;
use App\Repositories\Contracts\TournamentRepositoryInterface;
use App\Services\Tournament\TournamentCompletionGuardService;
use Illuminate\Pagination\LengthAwarePaginator;

class TournamentService
{
    public function __construct(
        private readonly TournamentRepositoryInterface $repository,
        private readonly PlanQuotaService $planQuotaService,
        private readonly TournamentCompletionGuardService $completionGuard,
    ) {}

    public function create(CreateTournamentDTO $dto): Tournament
    {
        $this->planQuotaService->assertCanCreateTournament($dto->createdBy, $dto->maxTeams);

        return $this->repository->create($dto);
    }

    public function update(Tournament $tournament, UpdateTournamentDTO $dto): Tournament
    {
        if ($dto->maxTeams !== null) {
            $this->planQuotaService->assertMaxTeamsWithinPlan((int) $tournament->created_by, $dto->maxTeams);
        }

        if ($dto->status !== null) {
            $nextStatus = TournamentStatus::from($dto->status);
            $this->completionGuard->assertCanCompleteTournament($tournament, $nextStatus);
            $this->planQuotaService->assertCanActivateTournament(
                (int) $tournament->created_by,
                $tournament,
                $nextStatus,
            );
        }

        return $this->repository->update($tournament, $dto);
    }

    public function updateStatus(Tournament $tournament, TournamentStatus $status): Tournament
    {
        $this->completionGuard->assertCanCompleteTournament($tournament, $status);
        $this->planQuotaService->assertCanActivateTournament((int) $tournament->created_by, $tournament, $status);

        return $this->repository->updateStatus($tournament, $status);
    }

    public function listByUser(int $userId, int $perPage = 15, ?string $status = null, array $with = []): LengthAwarePaginator
    {
        return $this->repository->paginateByUser($userId, $perPage, $status, $with);
    }

    /**
     * @param array<string> $with
     */
    public function listOrganizerFiltered(
        int $userId,
        OrganizerTournamentFilterDTO $filters,
        int $perPage = 12,
        array $with = ['settings', 'game', 'stages'],
    ): LengthAwarePaginator {
        return $this->repository->paginateOrganizerFiltered($userId, $perPage, $filters, $with);
    }

    /**
     * @return array{all: int, draft: int, published: int, live: int, completed: int}
     */
    public function organizerStatusCounts(int $userId): array
    {
        $counts = $this->repository->countByUserGroupedByStatus($userId);

        return array_merge(
            ['all' => array_sum($counts)],
            $counts,
        );
    }

    /**
     * @param array<string>|null $statuses
     */
    public function countByUser(int $userId, ?array $statuses = null): int
    {
        return $this->repository->countByUser($userId, $statuses);
    }
}
