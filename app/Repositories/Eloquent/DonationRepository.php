<?php

namespace App\Repositories\Eloquent;

use App\Enums\DonationStatus;
use App\Models\Donation;
use App\Repositories\Contracts\DonationRepositoryInterface;
use Illuminate\Support\Collection;

class DonationRepository implements DonationRepositoryInterface
{
    public function create(array $attributes): Donation
    {
        return Donation::query()->create($attributes);
    }

    public function findByRazorpayOrderId(string $orderId): ?Donation
    {
        return Donation::query()
            ->where('razorpay_order_id', $orderId)
            ->first();
    }

    public function markPaid(
        Donation $donation,
        string $paymentId,
        string $signature,
        string $receiptNumber
    ): Donation {
        $donation->update([
            'status' => DonationStatus::Paid,
            'razorpay_payment_id' => $paymentId,
            'razorpay_signature' => $signature,
            'receipt_number' => $receiptNumber,
            'failure_reason' => null,
            'paid_at' => now(),
        ]);

        return $donation->refresh();
    }

    public function markFailed(Donation $donation, string $reason): Donation
    {
        $donation->update([
            'status' => DonationStatus::Failed,
            'failure_reason' => $reason,
        ]);

        return $donation->refresh();
    }

    public function getRecentPublicSupporters(int $limit = 12): Collection
    {
        return Donation::query()
            ->paid()
            ->recentFirst()
            ->limit($limit)
            ->get([
                'id',
                'donor_name',
                'amount',
                'currency',
                'message',
                'is_anonymous',
                'receipt_number',
                'paid_at',
            ]);
    }

    public function getPaidSummary(): array
    {
        $row = Donation::query()
            ->paid()
            ->selectRaw('COUNT(*) as total_count, COALESCE(SUM(amount), 0) as total_amount')
            ->first();

        return [
            'supporters_count' => (int) ($row?->total_count ?? 0),
            'total_raised' => (int) ($row?->total_amount ?? 0),
        ];
    }
}

