<?php

declare(strict_types=1);

namespace App\Repositories\Eloquent;

use App\DTOs\Admin\AppErrorLogFilterDTO;
use App\Models\AppErrorLog;
use App\Repositories\Contracts\AppErrorLogRepositoryInterface;
use Illuminate\Database\Eloquent\Builder;

class AppErrorLogRepository implements AppErrorLogRepositoryInterface
{
    public function queryFiltered(AppErrorLogFilterDTO $filters): Builder
    {
        $query = AppErrorLog::query()
            ->with('user:id,name,email');

        if ($filters->platform !== null) {
            $query->where('platform', $filters->platform);
        }

        if ($filters->appVersion !== null) {
            $query->where('app_version', $filters->appVersion);
        }

        if ($filters->dateFrom !== null) {
            $query->whereDate('created_at', '>=', $filters->dateFrom);
        }

        if ($filters->dateTo !== null) {
            $query->whereDate('created_at', '<=', $filters->dateTo);
        }

        return $query->orderByDesc('id');
    }

    /**
     * @return array{
     *     total: int,
     *     today: int,
     *     last7Days: int,
     *     platforms: list<string>,
     *     versions: list<string>
     * }
     */
    public function getOverviewMetrics(): array
    {
        $total = AppErrorLog::query()->count();
        $today = AppErrorLog::query()->whereDate('created_at', now()->toDateString())->count();
        $last7Days = AppErrorLog::query()->where('created_at', '>=', now()->subDays(7))->count();

        $platforms = AppErrorLog::query()
            ->whereNotNull('platform')
            ->where('platform', '!=', '')
            ->distinct()
            ->orderBy('platform')
            ->pluck('platform')
            ->map(static fn ($value): string => (string) $value)
            ->values()
            ->all();

        $versions = AppErrorLog::query()
            ->whereNotNull('app_version')
            ->where('app_version', '!=', '')
            ->distinct()
            ->orderByDesc('app_version')
            ->pluck('app_version')
            ->map(static fn ($value): string => (string) $value)
            ->values()
            ->all();

        return [
            'total'     => $total,
            'today'     => $today,
            'last7Days' => $last7Days,
            'platforms' => $platforms,
            'versions'  => $versions,
        ];
    }

    public function findById(int $id): ?AppErrorLog
    {
        return AppErrorLog::query()
            ->with('user:id,name,email')
            ->find($id);
    }

    public function delete(AppErrorLog $log): bool
    {
        return (bool) $log->delete();
    }

    /**
     * @param list<int> $ids
     */
    public function deleteMany(array $ids): int
    {
        if ($ids === []) {
            return 0;
        }

        return AppErrorLog::query()->whereIn('id', $ids)->delete();
    }

    public function clearByFilters(AppErrorLogFilterDTO $filters): int
    {
        return $this->queryFiltered($filters)->delete();
    }
}

