<?php

declare(strict_types=1);

namespace App\DTOs;

use App\Enums\PaymentType;

final readonly class VerifyPaymentDTO
{
    public function __construct(
        public int         $planId,
        public PaymentType $paymentType,
        public string      $razorpayPaymentId,
        public string      $razorpaySignature,
        public ?string     $razorpayOrderId        = null,
        public ?string     $razorpaySubscriptionId = null,
    ) {}

    public static function fromRequest(array $data): self
    {
        return new self(
            planId:                 (int) $data['plan_id'],
            paymentType:            PaymentType::from($data['payment_type']),
            razorpayPaymentId:      $data['razorpay_payment_id'],
            razorpaySignature:      $data['razorpay_signature'],
            razorpayOrderId:        $data['razorpay_order_id'] ?? null,
            razorpaySubscriptionId: $data['razorpay_subscription_id'] ?? null,
        );
    }
}
