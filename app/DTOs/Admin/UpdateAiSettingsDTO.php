<?php

declare(strict_types=1);

namespace App\DTOs\Admin;

final readonly class UpdateAiSettingsDTO
{
    public function __construct(
        public bool $geminiEnabled,
        public bool $tournamentCopilotEnabled,
        public int $dailyGlobalLimit,
        public int $monthlyGlobalLimit,
        public int $dailyPerOrganizerLimit,
        public int $monthlyTokenLimit,
    ) {}

    /**
     * @param array<string, mixed> $data
     */
    public static function fromRequest(array $data): self
    {
        return new self(
            geminiEnabled: filter_var($data['gemini_enabled'] ?? false, FILTER_VALIDATE_BOOLEAN),
            tournamentCopilotEnabled: filter_var($data['tournament_copilot_enabled'] ?? false, FILTER_VALIDATE_BOOLEAN),
            dailyGlobalLimit: max(0, (int) ($data['daily_global_limit'] ?? 0)),
            monthlyGlobalLimit: max(0, (int) ($data['monthly_global_limit'] ?? 0)),
            dailyPerOrganizerLimit: max(0, (int) ($data['daily_per_organizer_limit'] ?? 0)),
            monthlyTokenLimit: max(0, (int) ($data['monthly_token_limit'] ?? 0)),
        );
    }
}

