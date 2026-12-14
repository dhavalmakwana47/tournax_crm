<?php

namespace App\Exceptions;

use RuntimeException;

class DonationException extends RuntimeException
{
    public static function orderCreationFailed(string $reason): self
    {
        return new self("Unable to create donation payment order: {$reason}");
    }

    public static function notFound(string $orderId): self
    {
        return new self("Donation record for order [{$orderId}] was not found.");
    }

    public static function signatureVerificationFailed(): self
    {
        return new self('Razorpay payment signature verification failed.');
    }

    public static function amountOutOfBounds(int $min, int $max): self
    {
        return new self("Donation amount must be between ₹{$min} and ₹{$max}.");
    }
}

