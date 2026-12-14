<?php

namespace App\Services\Contracts;

interface RazorpayGatewayInterface
{
    public function createOrder(float $amountInRupees, string $currency = 'INR', string $receipt = ''): array;

    public function verifyOrderSignature(string $orderId, string $paymentId, string $signature): bool;
}

