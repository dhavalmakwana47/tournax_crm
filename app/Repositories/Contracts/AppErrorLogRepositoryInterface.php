<?php

declare(strict_types=1);

namespace App\Repositories\Contracts;

use App\DTOs\Admin\AppErrorLogFilterDTO;
use App\Models\AppErrorLog;
use Illuminate\Database\Eloquent\Builder;

interface AppErrorLogRepositoryInterface
{
    public function queryFiltered(AppErrorLogFilterDTO $filters): Builder;

    /**
     * @return array{
     *     total: int,
     *     today: int,
     *     last7Days: int,
     *     platforms: list<string>,
     *     versions: list<string>
     * }
     */
    public function getOverviewMetrics(): array;

    public function findById(int $id): ?AppErrorLog;

    public function delete(AppErrorLog $log): bool;

    /**
     * @param list<int> $ids
     */
    public function deleteMany(array $ids): int;

    public function clearByFilters(AppErrorLogFilterDTO $filters): int;
}

