<?php

declare(strict_types=1);

namespace App\DTOs;

use App\Enums\PaymentType;

final readonly class InitiateSubscriptionDTO
{
    public function __construct(
        public int         $planId,
        public PaymentType $paymentType,
    ) {}

    public static function fromRequest(array $data): self
    {
        return new self(
            planId:      (int) $data['plan_id'],
            paymentType: PaymentType::from($data['payment_type']),
        );
    }
}
