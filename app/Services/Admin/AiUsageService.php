<?php

declare(strict_types=1);

namespace App\Services\Admin;

use App\DTOs\Admin\UpdateAiSettingsDTO;
use App\DTOs\Ocr\LogOcrUsageDTO;
use App\Enums\OcrDriver;
use App\Enums\OcrUsageStatus;
use App\Exceptions\MatchException;
use App\Models\OcrUsageLog;
use App\Repositories\Contracts\AppSettingRepositoryInterface;
use App\Repositories\Contracts\OcrUsageRepositoryInterface;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Carbon;

class AiUsageService
{
    public const KEY_GEMINI_ENABLED = 'ai_gemini_ocr_enabled';
    public const KEY_DAILY_LIMIT = 'ai_gemini_daily_limit';
    public const KEY_MONTHLY_LIMIT = 'ai_gemini_monthly_limit';
    public const KEY_PER_ORGANIZER_DAILY_LIMIT = 'ai_gemini_per_organizer_daily_limit';
    public const KEY_MONTHLY_TOKEN_LIMIT = 'ai_gemini_monthly_token_limit';

    public function __construct(
        private readonly OcrUsageRepositoryInterface $usageRepository,
        private readonly AppSettingRepositoryInterface $settingRepository,
    ) {}

    public function ensureGeminiAllowed(int $organizerId, bool $hasPersonalKey = false): void
    {
        $settings = $this->getSettings();

        if (! $settings['geminiEnabled']) {
            throw new MatchException(
                'AI Vision OCR (Google Gemini) is currently disabled by Admin. Please use Offline OCR (Tesseract).',
                422,
            );
        }

        // Organizers providing their own Gemini API key run against their personal quota.
        if ($hasPersonalKey) {
            return;
        }

        $todayStart = Carbon::today();
        $monthStart = Carbon::now()->startOfMonth();

        if ($settings['dailyGlobalLimit'] > 0) {
            $todayCount = $this->usageRepository->countSuccessfulRequestsSince(OcrDriver::Gemini, $todayStart);
            if ($todayCount >= $settings['dailyGlobalLimit']) {
                throw new MatchException(
                    "Daily AI OCR limit ({$settings['dailyGlobalLimit']} scans/day) reached. Please switch to Offline OCR (Tesseract) or try again tomorrow.",
                    429,
                );
            }
        }

        if ($settings['dailyPerOrganizerLimit'] > 0) {
            $orgTodayCount = $this->usageRepository->countSuccessfulRequestsSince(OcrDriver::Gemini, $todayStart, $organizerId);
            if ($orgTodayCount >= $settings['dailyPerOrganizerLimit']) {
                throw new MatchException(
                    "Your daily AI OCR quota ({$settings['dailyPerOrganizerLimit']} scans/day) is full. Please switch to Offline OCR (Tesseract).",
                    429,
                );
            }
        }

        if ($settings['monthlyGlobalLimit'] > 0) {
            $monthCount = $this->usageRepository->countSuccessfulRequestsSince(OcrDriver::Gemini, $monthStart);
            if ($monthCount >= $settings['monthlyGlobalLimit']) {
                throw new MatchException(
                    "Monthly AI OCR scan limit ({$settings['monthlyGlobalLimit']}/month) reached. Please contact Admin or use Offline OCR (Tesseract).",
                    429,
                );
            }
        }

        if ($settings['monthlyTokenLimit'] > 0) {
            $monthTokens = $this->usageRepository->sumTokensSince(OcrDriver::Gemini, $monthStart);
            if ($monthTokens >= $settings['monthlyTokenLimit']) {
                throw new MatchException(
                    'Monthly AI OCR token budget reached. Please contact Admin or use Offline OCR (Tesseract).',
                    429,
                );
            }
        }
    }

    public function recordScan(LogOcrUsageDTO $dto): OcrUsageLog
    {
        return $this->usageRepository->create($dto);
    }

    /**
     * @return array<string, mixed>
     */
    public function getSettings(): array
    {
        return [
            'geminiEnabled'          => filter_var($this->settingRepository->getValue(self::KEY_GEMINI_ENABLED, '1'), FILTER_VALIDATE_BOOLEAN),
            'dailyGlobalLimit'       => max(0, (int) ($this->settingRepository->getValue(self::KEY_DAILY_LIMIT, '100') ?? 100)),
            'monthlyGlobalLimit'     => max(0, (int) ($this->settingRepository->getValue(self::KEY_MONTHLY_LIMIT, '2000') ?? 2000)),
            'dailyPerOrganizerLimit' => max(0, (int) ($this->settingRepository->getValue(self::KEY_PER_ORGANIZER_DAILY_LIMIT, '20') ?? 20)),
            'monthlyTokenLimit'      => max(0, (int) ($this->settingRepository->getValue(self::KEY_MONTHLY_TOKEN_LIMIT, '2000000') ?? 2000000)),
            'geminiModel'            => (string) config('services.ocr.gemini_model', 'gemini-3.5-flash-lite'),
            'hasApiKey'              => ! empty(config('gemini.api_key')),
            'defaultDriver'          => (string) config('services.ocr.default_driver', 'tesseract'),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public function getAdminOverview(): array
    {
        $settings = $this->getSettings();
        $metrics  = $this->usageRepository->getSummaryMetrics(Carbon::today(), Carbon::now()->startOfMonth());

        return [
            'settings'      => $settings,
            'metrics'       => $metrics,
            'percentages'   => [
                'dailyRequests'  => $this->percentOf($metrics['today_requests'], $settings['dailyGlobalLimit']),
                'monthlyRequests' => $this->percentOf($metrics['month_requests'], $settings['monthlyGlobalLimit']),
                'monthlyTokens'  => $this->percentOf($metrics['month_tokens'], $settings['monthlyTokenLimit']),
            ],
            'topOrganizers' => $this->usageRepository->getTopOrganizersThisMonth(Carbon::now()->startOfMonth()),
            'drivers'       => OcrDriver::cases(),
            'statuses'      => OcrUsageStatus::cases(),
        ];
    }

    public function getDatatableQuery(?string $driver = null, ?string $status = null): Builder
    {
        return $this->usageRepository->adminDatatableQuery($driver, $status);
    }

    public function updateSettings(UpdateAiSettingsDTO $dto, int $adminId): void
    {
        $this->settingRepository->setValue(self::KEY_GEMINI_ENABLED, $dto->geminiEnabled ? '1' : '0', $adminId);
        $this->settingRepository->setValue(self::KEY_DAILY_LIMIT, (string) $dto->dailyGlobalLimit, $adminId);
        $this->settingRepository->setValue(self::KEY_MONTHLY_LIMIT, (string) $dto->monthlyGlobalLimit, $adminId);
        $this->settingRepository->setValue(self::KEY_PER_ORGANIZER_DAILY_LIMIT, (string) $dto->dailyPerOrganizerLimit, $adminId);
        $this->settingRepository->setValue(self::KEY_MONTHLY_TOKEN_LIMIT, (string) $dto->monthlyTokenLimit, $adminId);
    }

    private function percentOf(int $used, int $limit): int
    {
        if ($limit <= 0) {
            return 0;
        }

        return (int) min(100, round(($used / $limit) * 100));
    }
}

