<?php

declare(strict_types=1);

namespace App\Services\Admin;

use App\DTOs\Admin\UpdateAiSettingsDTO;
use App\DTOs\Ocr\LogOcrUsageDTO;
use App\Enums\AiFeature;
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

    public const KEY_TOURNAMENT_COPILOT_ENABLED = 'ai_tournament_copilot_enabled';

    public const KEY_DAILY_LIMIT = 'ai_gemini_daily_limit';

    public const KEY_MONTHLY_LIMIT = 'ai_gemini_monthly_limit';

    public const KEY_PER_ORGANIZER_DAILY_LIMIT = 'ai_gemini_per_organizer_daily_limit';

    public const KEY_MONTHLY_TOKEN_LIMIT = 'ai_gemini_monthly_token_limit';

    public function __construct(
        private readonly OcrUsageRepositoryInterface $usageRepository,
        private readonly AppSettingRepositoryInterface $settingRepository,
    ) {}

    public function ensureGeminiAllowed(
        int $organizerId,
        bool $hasPersonalKey = false,
        AiFeature $feature = AiFeature::Ocr,
    ): void {
        $settings = $this->getSettings();
        $this->assertGeminiEnabled($settings, $feature);

        if ($hasPersonalKey) {
            return;
        }

        $this->assertSharedQuotas($organizerId, $settings, $feature);
    }

    public function ensureFeatureEnabled(AiFeature $feature): void
    {
        $this->assertGeminiEnabled($this->getSettings(), $feature);
    }

    /**
     * @param  array<string, mixed>  $settings
     */
    private function assertGeminiEnabled(array $settings, AiFeature $feature): void
    {
        $enabled = $feature === AiFeature::TournamentCopilot
            ? (bool) $settings['tournamentCopilotEnabled']
            : (bool) $settings['geminiEnabled'];

        if ($enabled) {
            return;
        }

        $message = $feature === AiFeature::TournamentCopilot
            ? 'AI Tournament Setup Copilot is currently disabled by Admin.'
            : 'AI Vision OCR (Google Gemini) is currently disabled by Admin. Please use Offline OCR (Tesseract).';

        throw new MatchException($message, 422);
    }

    public function isTournamentCopilotEnabled(): bool
    {
        return (bool) $this->getSettings()['tournamentCopilotEnabled'];
    }

    /**
     * @param  array<string, mixed>  $settings
     */
    private function assertSharedQuotas(int $organizerId, array $settings, AiFeature $feature): void
    {
        $todayStart = Carbon::today();
        $monthStart = Carbon::now()->startOfMonth();
        $this->assertDailyQuotas($organizerId, $settings, $feature, $todayStart);
        $this->assertMonthlyQuotas($settings, $feature, $monthStart);
    }

    /**
     * @param  array<string, mixed>  $settings
     */
    private function assertDailyQuotas(int $organizerId, array $settings, AiFeature $feature, Carbon $todayStart): void
    {
        if ($settings['dailyGlobalLimit'] > 0) {
            $todayCount = $this->usageRepository->countSuccessfulRequestsSince(OcrDriver::Gemini, $todayStart);
            if ($todayCount >= $settings['dailyGlobalLimit']) {
                throw new MatchException($this->dailyGlobalMessage($feature, (int) $settings['dailyGlobalLimit']), 429);
            }
        }

        if ($settings['dailyPerOrganizerLimit'] > 0) {
            $orgTodayCount = $this->usageRepository->countSuccessfulRequestsSince(OcrDriver::Gemini, $todayStart, $organizerId);
            if ($orgTodayCount >= $settings['dailyPerOrganizerLimit']) {
                throw new MatchException($this->dailyOrganizerMessage($feature, (int) $settings['dailyPerOrganizerLimit']), 429);
            }
        }
    }

    /**
     * @param  array<string, mixed>  $settings
     */
    private function assertMonthlyQuotas(array $settings, AiFeature $feature, Carbon $monthStart): void
    {
        if ($settings['monthlyGlobalLimit'] > 0) {
            $monthCount = $this->usageRepository->countSuccessfulRequestsSince(OcrDriver::Gemini, $monthStart);
            if ($monthCount >= $settings['monthlyGlobalLimit']) {
                throw new MatchException($this->monthlyScanMessage($feature, (int) $settings['monthlyGlobalLimit']), 429);
            }
        }

        if ($settings['monthlyTokenLimit'] > 0) {
            $monthTokens = $this->usageRepository->sumTokensSince(OcrDriver::Gemini, $monthStart);
            if ($monthTokens >= $settings['monthlyTokenLimit']) {
                throw new MatchException($this->monthlyTokenMessage($feature), 429);
            }
        }
    }

    private function dailyGlobalMessage(AiFeature $feature, int $limit): string
    {
        if ($feature === AiFeature::TournamentCopilot) {
            return "Daily AI Setup Copilot limit ({$limit} requests/day) reached. Add your own Gemini API key or try again tomorrow.";
        }

        return "Daily AI OCR limit ({$limit} scans/day) reached. Please switch to Offline OCR (Tesseract) or try again tomorrow.";
    }

    private function dailyOrganizerMessage(AiFeature $feature, int $limit): string
    {
        if ($feature === AiFeature::TournamentCopilot) {
            return "Your daily AI Setup Copilot quota ({$limit} requests/day) is full. Add your own Gemini API key or try again tomorrow.";
        }

        return "Your daily AI OCR quota ({$limit} scans/day) is full. Please switch to Offline OCR (Tesseract).";
    }

    private function monthlyScanMessage(AiFeature $feature, int $limit): string
    {
        if ($feature === AiFeature::TournamentCopilot) {
            return "Monthly AI Setup Copilot limit ({$limit}/month) reached. Please contact Admin or add your own Gemini API key.";
        }

        return "Monthly AI OCR scan limit ({$limit}/month) reached. Please contact Admin or use Offline OCR (Tesseract).";
    }

    private function monthlyTokenMessage(AiFeature $feature): string
    {
        if ($feature === AiFeature::TournamentCopilot) {
            return 'Monthly AI Setup Copilot token budget reached. Please contact Admin or add your own Gemini API key.';
        }

        return 'Monthly AI OCR token budget reached. Please contact Admin or use Offline OCR (Tesseract).';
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
            'geminiEnabled' => filter_var($this->settingRepository->getValue(self::KEY_GEMINI_ENABLED, '1'), FILTER_VALIDATE_BOOLEAN),
            'tournamentCopilotEnabled' => filter_var(
                $this->settingRepository->getValue(self::KEY_TOURNAMENT_COPILOT_ENABLED, '1'),
                FILTER_VALIDATE_BOOLEAN,
            ),
            'dailyGlobalLimit' => max(0, (int) ($this->settingRepository->getValue(self::KEY_DAILY_LIMIT, '100') ?? 100)),
            'monthlyGlobalLimit' => max(0, (int) ($this->settingRepository->getValue(self::KEY_MONTHLY_LIMIT, '2000') ?? 2000)),
            'dailyPerOrganizerLimit' => max(0, (int) ($this->settingRepository->getValue(self::KEY_PER_ORGANIZER_DAILY_LIMIT, '20') ?? 20)),
            'monthlyTokenLimit' => max(0, (int) ($this->settingRepository->getValue(self::KEY_MONTHLY_TOKEN_LIMIT, '2000000') ?? 2000000)),
            'geminiModel' => (string) config('services.ocr.gemini_model', 'gemini-3.5-flash-lite'),
            'hasApiKey' => ! empty(config('gemini.api_key')),
            'defaultDriver' => (string) config('services.ocr.default_driver', 'tesseract'),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public function getAdminOverview(): array
    {
        $settings = $this->getSettings();
        $metrics = $this->usageRepository->getSummaryMetrics(Carbon::today(), Carbon::now()->startOfMonth());

        return [
            'settings' => $settings,
            'metrics' => $metrics,
            'percentages' => [
                'dailyRequests' => $this->percentOf($metrics['today_requests'], $settings['dailyGlobalLimit']),
                'monthlyRequests' => $this->percentOf($metrics['month_requests'], $settings['monthlyGlobalLimit']),
                'monthlyTokens' => $this->percentOf($metrics['month_tokens'], $settings['monthlyTokenLimit']),
            ],
            'topOrganizers' => $this->usageRepository->getTopOrganizersThisMonth(Carbon::now()->startOfMonth()),
            'drivers' => OcrDriver::cases(),
            'statuses' => OcrUsageStatus::cases(),
        ];
    }

    public function getDatatableQuery(?string $driver = null, ?string $status = null): Builder
    {
        return $this->usageRepository->adminDatatableQuery($driver, $status);
    }

    public function updateSettings(UpdateAiSettingsDTO $dto, int $adminId): void
    {
        $this->settingRepository->setValue(self::KEY_GEMINI_ENABLED, $dto->geminiEnabled ? '1' : '0', $adminId);
        $this->settingRepository->setValue(
            self::KEY_TOURNAMENT_COPILOT_ENABLED,
            $dto->tournamentCopilotEnabled ? '1' : '0',
            $adminId,
        );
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
