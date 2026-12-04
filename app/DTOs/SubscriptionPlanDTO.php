<?php

declare(strict_types=1);

namespace App\DTOs;

final class SubscriptionPlanDTO
{
    public function __construct(
        public readonly string  $name,
        public readonly string  $slug,
        public readonly float   $price,
        public readonly string  $currency,
        public readonly string  $billingCycle,
        public readonly bool    $isActive,
        public readonly ?int    $maxTeams,
        public readonly ?int    $maxTournaments,
        public readonly ?string $description,
        public readonly array   $featurePivot = [],
        public readonly ?float  $actualPrice = null,
        public readonly ?float  $oneTimePrice = null,
        public readonly ?float  $oneTimeActualPrice = null,
    ) {}

    public static function fromRequest(array $data): self
    {
        return new self(
            name:               $data['name'],
            slug:               $data['slug'],
            price:              (float) $data['price'],
            currency:           $data['currency'] ?? 'USD',
            billingCycle:       $data['billing_cycle'],
            isActive:           (bool) ($data['is_active'] ?? true),
            maxTeams:           isset($data['max_teams']) ? (int) $data['max_teams'] : null,
            maxTournaments:     isset($data['max_tournaments']) ? (int) $data['max_tournaments'] : null,
            description:        $data['description'] ?? null,
            featurePivot:       $data['feature_pivot'] ?? [],
            actualPrice:        isset($data['actual_price']) ? (float) $data['actual_price'] : null,
            oneTimePrice:       isset($data['one_time_price']) ? (float) $data['one_time_price'] : null,
            oneTimeActualPrice: isset($data['one_time_actual_price']) ? (float) $data['one_time_actual_price'] : null,
        );
    }
}
