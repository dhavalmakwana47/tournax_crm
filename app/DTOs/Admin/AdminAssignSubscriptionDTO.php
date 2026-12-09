<?php

declare(strict_types=1);

namespace App\DTOs\Admin;

use App\Enums\SubscriptionStatus;

final readonly class AdminAssignSubscriptionDTO
{
    /**
     * @param array<int, array{value: string}> $featurePivot
     */
    public function __construct(
        public int $userId,
        public string $mode,
        public ?int $planId,
        public SubscriptionStatus $status,
        public string $startDate,
        public ?string $endDate,
        public bool $cancelPreviousActive,
        public ?string $referenceNote,
        public ?string $customPlanName,
        public float $customPrice,
        public string $customCurrency,
        public ?int $customMaxTournaments,
        public ?int $customMaxTeams,
        public ?string $customDescription,
        public array $featurePivot,
    ) {}

    /**
     * @param array<string, mixed> $data
     */
    public static function fromRequest(array $data): self
    {
        $featurePivot = [];
        $rawFeatures  = $data['features'] ?? [];

        if (is_array($rawFeatures)) {
            foreach ($rawFeatures as $featureId => $entry) {
                if (! is_array($entry) || empty($entry['enabled'])) {
                    continue;
                }
                $value = trim((string) ($entry['value'] ?? ''));
                $featurePivot[(int) $featureId] = [
                    'value' => $value !== '' ? $value : 'Yes',
                ];
            }
        }

        $nullableInt = static fn (mixed $v): ?int => ($v !== null && $v !== '') ? (int) $v : null;
        $trimmed     = static fn (mixed $v): ?string => ($v !== null && trim((string) $v) !== '') ? trim((string) $v) : null;

        return new self(
            userId:               (int) $data['user_id'],
            mode:                 (string) $data['mode'],
            planId:               $nullableInt($data['plan_id'] ?? null),
            status:               SubscriptionStatus::from((string) $data['status']),
            startDate:            (string) $data['start_date'],
            endDate:              $trimmed($data['end_date'] ?? null),
            cancelPreviousActive: array_key_exists('cancel_previous_active', $data) ? (bool) $data['cancel_previous_active'] : true,
            referenceNote:        $trimmed($data['reference_note'] ?? null),
            customPlanName:       $trimmed($data['custom_plan_name'] ?? null),
            customPrice:          (float) ($data['custom_price'] ?? 0),
            customCurrency:       strtoupper((string) ($trimmed($data['custom_currency'] ?? null) ?? 'INR')),
            customMaxTournaments: $nullableInt($data['custom_max_tournaments'] ?? null),
            customMaxTeams:       $nullableInt($data['custom_max_teams'] ?? null),
            customDescription:    $trimmed($data['custom_description'] ?? null),
            featurePivot:         $featurePivot,
        );
    }
}

