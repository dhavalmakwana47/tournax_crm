<?php

declare(strict_types=1);

namespace App\Http\Resources\Admin;

use App\Models\UserSubscription;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin UserSubscription */
class AdminUserSubscriptionResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id'                       => $this->id,
            'status'                   => $this->status?->value ?? (string) $this->status,
            'payment_provider'         => $this->payment_provider?->value ?? (string) $this->payment_provider,
            'payment_type'             => $this->payment_type?->value ?? (string) $this->payment_type,
            'auto_renew'               => (bool) $this->auto_renew,
            'start_date'               => $this->start_date?->toDateString(),
            'end_date'                 => $this->end_date?->toDateString(),
            'razorpay_order_id'        => $this->razorpay_order_id,
            'razorpay_subscription_id' => $this->razorpay_subscription_id,
            'razorpay_payment_id'      => $this->razorpay_payment_id,
            'user_name'                => $this->user?->name,
            'user_email'               => $this->user?->email,
            'organization_name'        => $this->user?->organization?->name,
            'plan_name'                => $this->plan?->name,
            'created_at'               => $this->created_at?->toIso8601String(),
        ];
    }
}

