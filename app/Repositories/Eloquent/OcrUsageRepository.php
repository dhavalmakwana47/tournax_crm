<?php

declare(strict_types=1);

namespace App\Repositories\Eloquent;

use App\DTOs\Ocr\LogOcrUsageDTO;
use App\Enums\OcrDriver;
use App\Enums\OcrUsageStatus;
use App\Models\OcrUsageLog;
use App\Repositories\Contracts\OcrUsageRepositoryInterface;
use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;
use Illuminate\Support\Str;

class OcrUsageRepository implements OcrUsageRepositoryInterface
{
    public function create(LogOcrUsageDTO $dto): OcrUsageLog
    {
        return OcrUsageLog::create([
            'user_id'           => $dto->userId,
            'match_id'          => $dto->matchId,
            'driver'            => $dto->driver->value,
            'model'             => $dto->model,
            'key_source'        => $dto->keySource,
            'images_count'      => max(0, $dto->imagesCount),
            'prompt_tokens'     => max(0, $dto->promptTokens),
            'candidates_tokens' => max(0, $dto->candidatesTokens),
            'total_tokens'      => max(0, $dto->totalTokens),
            'status'            => $dto->status->value,
            'error_message'     => $dto->errorMessage ? Str::limit($dto->errorMessage, 490) : null,
            'duration_ms'       => max(0, $dto->durationMs),
        ]);
    }

    public function countSuccessfulRequestsSince(OcrDriver $driver, CarbonInterface $since, ?int $userId = null): int
    {
        return (int) OcrUsageLog::query()
            ->where('driver', $driver->value)
            ->where('status', OcrUsageStatus::Success->value)
            ->where('created_at', '>=', $since)
            ->when($userId !== null, fn (Builder $q) => $q->where('user_id', $userId))
            ->count();
    }

    public function sumTokensSince(OcrDriver $driver, CarbonInterface $since): int
    {
        return (int) OcrUsageLog::query()
            ->where('driver', $driver->value)
            ->where('status', OcrUsageStatus::Success->value)
            ->where('created_at', '>=', $since)
            ->sum('total_tokens');
    }

    public function getSummaryMetrics(CarbonInterface $todayStart, CarbonInterface $monthStart): array
    {
        $geminiMonth = OcrUsageLog::query()
            ->where('driver', OcrDriver::Gemini->value)
            ->where('created_at', '>=', $monthStart)
            ->selectRaw("
                SUM(CASE WHEN status = 'success' THEN 1 ELSE 0 END) as month_requests,
                SUM(CASE WHEN status = 'success' AND created_at >= ? THEN 1 ELSE 0 END) as today_requests,
                COALESCE(SUM(CASE WHEN status = 'success' THEN images_count ELSE 0 END), 0) as month_images,
                COALESCE(SUM(CASE WHEN status = 'success' AND created_at >= ? THEN images_count ELSE 0 END), 0) as today_images,
                COALESCE(SUM(CASE WHEN status = 'success' THEN prompt_tokens ELSE 0 END), 0) as month_prompt_tokens,
                COALESCE(SUM(CASE WHEN status = 'success' THEN candidates_tokens ELSE 0 END), 0) as month_candidates_tokens,
                COALESCE(SUM(CASE WHEN status = 'success' THEN total_tokens ELSE 0 END), 0) as month_tokens,
                COALESCE(SUM(CASE WHEN status = 'success' AND created_at >= ? THEN total_tokens ELSE 0 END), 0) as today_tokens,
                SUM(CASE WHEN status IN ('failed', 'rate_limited') THEN 1 ELSE 0 END) as month_errors
            ", [$todayStart, $todayStart, $todayStart])
            ->first();

        $tesseractMonth = (int) OcrUsageLog::query()
            ->where('driver', OcrDriver::Tesseract->value)
            ->where('status', OcrUsageStatus::Success->value)
            ->where('created_at', '>=', $monthStart)
            ->count();

        return [
            'today_requests'          => (int) ($geminiMonth->today_requests ?? 0),
            'month_requests'          => (int) ($geminiMonth->month_requests ?? 0),
            'today_images'            => (int) ($geminiMonth->today_images ?? 0),
            'month_images'            => (int) ($geminiMonth->month_images ?? 0),
            'today_tokens'            => (int) ($geminiMonth->today_tokens ?? 0),
            'month_prompt_tokens'     => (int) ($geminiMonth->month_prompt_tokens ?? 0),
            'month_candidates_tokens' => (int) ($geminiMonth->month_candidates_tokens ?? 0),
            'month_tokens'            => (int) ($geminiMonth->month_tokens ?? 0),
            'month_errors'            => (int) ($geminiMonth->month_errors ?? 0),
            'tesseract_month'         => $tesseractMonth,
        ];
    }

    public function getTopOrganizersThisMonth(CarbonInterface $monthStart, int $limit = 5): Collection
    {
        return OcrUsageLog::query()
            ->with(['user:id,name,email', 'user.organization:id,user_id,name'])
            ->where('driver', OcrDriver::Gemini->value)
            ->where('created_at', '>=', $monthStart)
            ->selectRaw('user_id, COUNT(*) as scans_count, COALESCE(SUM(images_count), 0) as images_sum, COALESCE(SUM(total_tokens), 0) as tokens_sum')
            ->groupBy('user_id')
            ->orderByDesc('scans_count')
            ->limit($limit)
            ->get();
    }

    public function adminDatatableQuery(?string $driver = null, ?string $status = null): Builder
    {
        return OcrUsageLog::query()
            ->select('ocr_usage_logs.*')
            ->with([
                'user:id,name,email',
                'user.organization:id,user_id,name',
                'match:id,match_number,name',
            ])
            ->when($driver !== null && $driver !== '', fn (Builder $q) => $q->where('driver', $driver))
            ->when($status !== null && $status !== '', fn (Builder $q) => $q->where('status', $status))
            ->latest('id');
    }
}

