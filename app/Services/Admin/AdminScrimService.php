<?php

declare(strict_types=1);

namespace App\Services\Admin;

use App\DTOs\Admin\AdminScrimFilterDTO;
use App\DTOs\Admin\AdminUpdateScrimStatusDTO;
use App\Enums\ScrimSeriesStatus;
use App\Exceptions\ScrimException;
use App\Models\ScrimSeries;
use App\Repositories\Contracts\GameRepositoryInterface;
use App\Repositories\Contracts\ScrimRepositoryInterface;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Support\Facades\Log;
use Throwable;

class AdminScrimService
{
    public function __construct(
        private readonly ScrimRepositoryInterface $scrimRepository,
        private readonly GameRepositoryInterface $gameRepository,
    ) {}

    /**
     * @return array<string, mixed>
     */
    public function getIndexPayload(): array
    {
        return [
            'games'        => $this->gameRepository->all(),
            'statusCounts' => $this->scrimRepository->countAllGroupedByStatus(),
            'statuses'     => ScrimSeriesStatus::cases(),
        ];
    }

    public function getDatatableQuery(AdminScrimFilterDTO $filters): Builder
    {
        return $this->scrimRepository->adminDatatableQuery(
            $filters->status,
            $filters->gameId,
        );
    }

    /**
     * @return array{all: int, draft: int, active: int, paused: int, closed: int}
     */
    public function getStatusCounts(): array
    {
        return $this->scrimRepository->countAllGroupedByStatus();
    }

    /**
     * @throws ScrimException
     */
    public function updateStatus(int $scrimId, AdminUpdateScrimStatusDTO $dto, int $adminId): ScrimSeries
    {
        $series = $this->findOrFailScrim($scrimId);
        $previousStatus = $series->status?->value ?? (string) $series->status;

        $updated = $this->scrimRepository->updateStatus($series, $dto->status);

        Log::info('Admin updated scrim series status', [
            'admin_id'        => $adminId,
            'scrim_series_id' => $updated->id,
            'previous_status' => $previousStatus,
            'new_status'      => $dto->status->value,
        ]);

        return $updated;
    }

    /**
     * @throws ScrimException
     */
    public function deleteScrim(int $scrimId, int $adminId): string
    {
        $series = $this->findOrFailScrim($scrimId);
        $name   = $series->name;

        try {
            $this->scrimRepository->delete($series);
        } catch (Throwable $e) {
            Log::error('Admin failed to delete scrim series', [
                'admin_id'        => $adminId,
                'scrim_series_id' => $scrimId,
                'error'           => $e->getMessage(),
            ]);

            throw new ScrimException('Failed to delete scrim series: '.$e->getMessage(), 500);
        }

        Log::info('Admin deleted scrim series', [
            'admin_id'        => $adminId,
            'scrim_series_id' => $scrimId,
            'name'            => $name,
        ]);

        return $name;
    }

    /**
     * @throws ScrimException
     */
    private function findOrFailScrim(int $scrimId): ScrimSeries
    {
        try {
            return $this->scrimRepository->findById($scrimId);
        } catch (ModelNotFoundException) {
            throw new ScrimException("Scrim series #{$scrimId} was not found.", 404);
        }
    }
}

