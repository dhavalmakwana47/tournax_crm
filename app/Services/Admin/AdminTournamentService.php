<?php

declare(strict_types=1);

namespace App\Services\Admin;

use App\DTOs\AdminTournamentFilterDTO;
use App\DTOs\AdminUpdateTournamentStatusDTO;
use App\Enums\TournamentStatus;
use App\Exceptions\TournamentException;
use App\Models\Tournament;
use App\Repositories\Contracts\GameRepositoryInterface;
use App\Repositories\Contracts\TournamentRepositoryInterface;
use App\Services\Tournament\TournamentCompletionGuardService;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Support\Facades\Log;
use Throwable;

class AdminTournamentService
{
    public function __construct(
        private readonly TournamentRepositoryInterface $tournamentRepository,
        private readonly GameRepositoryInterface $gameRepository,
        private readonly TournamentCompletionGuardService $completionGuard,
    ) {}

    /**
     * @return array<string, mixed>
     */
    public function getIndexPayload(): array
    {
        return [
            'games'        => $this->gameRepository->all(),
            'statusCounts' => $this->tournamentRepository->countAllGroupedByStatus(),
            'statuses'     => TournamentStatus::cases(),
        ];
    }

    public function getDatatableQuery(AdminTournamentFilterDTO $filters): Builder
    {
        return $this->tournamentRepository->adminDatatableQuery(
            $filters->status,
            $filters->gameId,
        );
    }

    /**
     * @return array{all: int, draft: int, published: int, live: int, completed: int}
     */
    public function getStatusCounts(): array
    {
        return $this->tournamentRepository->countAllGroupedByStatus();
    }

    /**
     * @throws TournamentException
     */
    public function updateStatus(int $tournamentId, AdminUpdateTournamentStatusDTO $dto, int $adminId): Tournament
    {
        $tournament     = $this->findOrFailTournament($tournamentId);
        $this->completionGuard->assertCanCompleteTournament($tournament, $dto->status);
        $previousStatus = $tournament->status?->value ?? (string) $tournament->status;

        $updated = $this->tournamentRepository->updateStatus($tournament, $dto->status);

        Log::info('Admin updated tournament status', [
            'admin_id'        => $adminId,
            'tournament_id'   => $updated->id,
            'previous_status' => $previousStatus,
            'new_status'      => $dto->status->value,
        ]);

        return $updated;
    }

    /**
     * @throws TournamentException
     */
    public function deleteTournament(int $tournamentId, int $adminId): string
    {
        $tournament = $this->findOrFailTournament($tournamentId);
        $name       = $tournament->name;

        try {
            $this->tournamentRepository->delete($tournament);
        } catch (Throwable $e) {
            Log::error('Admin failed to delete tournament', [
                'admin_id'      => $adminId,
                'tournament_id' => $tournamentId,
                'error'         => $e->getMessage(),
            ]);

            throw TournamentException::deleteFailed($e->getMessage());
        }

        Log::info('Admin deleted tournament', [
            'admin_id'      => $adminId,
            'tournament_id' => $tournamentId,
            'name'          => $name,
        ]);

        return $name;
    }

    /**
     * @throws TournamentException
     */
    private function findOrFailTournament(int $tournamentId): Tournament
    {
        try {
            return $this->tournamentRepository->findById($tournamentId);
        } catch (ModelNotFoundException) {
            throw TournamentException::notFound($tournamentId);
        }
    }
}

