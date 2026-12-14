<?php

namespace App\Http\Resources;

use App\Models\Donation;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin Donation */
class DonationResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'donor_name' => $this->displayDonorName(),
            'amount' => $this->amount,
            'currency' => $this->currency,
            'message' => $this->message,
            'is_anonymous' => $this->is_anonymous,
            'status' => $this->status?->value,
            'receipt_number' => $this->receipt_number,
            'razorpay_payment_id' => $this->razorpay_payment_id,
            'paid_at' => $this->paid_at?->toIso8601String(),
            'paid_at_human' => $this->paid_at?->diffForHumans(),
        ];
    }
}

