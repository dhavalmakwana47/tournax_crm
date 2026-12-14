<?php

namespace App\Repositories\Contracts;

use App\Models\Donation;
use Illuminate\Support\Collection;

interface DonationRepositoryInterface
{
    public function create(array $attributes): Donation;

    public function findByRazorpayOrderId(string $orderId): ?Donation;

    public function markPaid(
        Donation $donation,
        string $paymentId,
        string $signature,
        string $receiptNumber
    ): Donation;

    public function markFailed(Donation $donation, string $reason): Donation;

    /**
     * @return Collection<int, Donation>
     */
    public function getRecentPublicSupporters(int $limit = 12): Collection;

    public function getPaidSummary(): array;
}

