<?php

declare(strict_types=1);

namespace App\Repositories\Contracts;

use App\DTOs\Ocr\LogOcrUsageDTO;
use App\Enums\OcrDriver;
use App\Models\OcrUsageLog;
use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;

interface OcrUsageRepositoryInterface
{
    public function create(LogOcrUsageDTO $dto): OcrUsageLog;

    public function countSuccessfulRequestsSince(OcrDriver $driver, CarbonInterface $since, ?int $userId = null): int;

    public function sumTokensSince(OcrDriver $driver, CarbonInterface $since): int;

    /**
     * @return array<string, int>
     */
    public function getSummaryMetrics(CarbonInterface $todayStart, CarbonInterface $monthStart): array;

    /**
     * @return Collection<int, mixed>
     */
    public function getTopOrganizersThisMonth(CarbonInterface $monthStart, int $limit = 5): Collection;

    public function adminDatatableQuery(?string $driver = null, ?string $status = null): Builder;
}

