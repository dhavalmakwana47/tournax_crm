<?php

namespace App\DTOs;

readonly class VerifyDonationDTO
{
    public function __construct(
        public string $razorpayOrderId,
        public string $razorpayPaymentId,
        public string $razorpaySignature,
    ) {}
}

