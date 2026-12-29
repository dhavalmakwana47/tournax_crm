<?php

declare(strict_types=1);

namespace App\Services\Admin;

use App\DTOs\Admin\AppErrorLogFilterDTO;
use App\Exceptions\AppErrorLogNotFoundException;
use App\Models\AppErrorLog;
use App\Repositories\Contracts\AppErrorLogRepositoryInterface;
use Illuminate\Database\Eloquent\Builder;

final readonly class AppErrorLogService
{
    public function __construct(
        private AppErrorLogRepositoryInterface $repository,
    ) {}

    /**
     * @return array{
     *     metrics: array{total: int, today: int, last7Days: int},
     *     platforms: list<string>,
     *     versions: list<string>
     * }
     */
    public function getOverview(): array
    {
        $data = $this->repository->getOverviewMetrics();

        return [
            'metrics' => [
                'total'     => $data['total'],
                'today'     => $data['today'],
                'last7Days' => $data['last7Days'],
            ],
            'platforms' => $data['platforms'],
            'versions'  => $data['versions'],
        ];
    }

    public function getDatatableQuery(AppErrorLogFilterDTO $filters): Builder
    {
        return $this->repository->queryFiltered($filters);
    }

    /**
     * @throws AppErrorLogNotFoundException
     */
    public function findOrFail(int $id): AppErrorLog
    {
        $log = $this->repository->findById($id);

        if ($log === null) {
            throw AppErrorLogNotFoundException::withId($id);
        }

        return $log;
    }

    /**
     * @throws AppErrorLogNotFoundException
     */
    public function deleteLog(int $id): bool
    {
        $log = $this->findOrFail($id);

        return $this->repository->delete($log);
    }

    /**
     * @param list<int> $ids
     */
    public function deleteMany(array $ids): int
    {
        $normalized = array_values(array_unique(array_filter(
            array_map('intval', $ids),
            static fn (int $id): bool => $id > 0,
        )));

        return $this->repository->deleteMany($normalized);
    }

    public function clearLogs(AppErrorLogFilterDTO $filters): int
    {
        return $this->repository->clearByFilters($filters);
    }
}

