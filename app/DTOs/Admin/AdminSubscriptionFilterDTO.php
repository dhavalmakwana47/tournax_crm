<?php

declare(strict_types=1);

namespace App\DTOs\Admin;

final readonly class AdminSubscriptionFilterDTO
{
    public function __construct(
        public ?string $status,
        public ?int $planId,
        public ?string $paymentProvider,
        public ?string $paymentType,
    ) {}

    /**
     * @param array<string, mixed> $data
     */
    public static function fromRequest(array $data): self
    {
        return new self(
            status:          isset($data['status']) && $data['status'] !== '' ? (string) $data['status'] : null,
            planId:          isset($data['plan_id']) && $data['plan_id'] !== '' ? (int) $data['plan_id'] : null,
            paymentProvider: isset($data['payment_provider']) && $data['payment_provider'] !== '' ? (string) $data['payment_provider'] : null,
            paymentType:     isset($data['payment_type']) && $data['payment_type'] !== '' ? (string) $data['payment_type'] : null,
        );
    }
}

