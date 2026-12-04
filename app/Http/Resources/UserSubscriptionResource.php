<?php

declare(strict_types=1);

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class UserSubscriptionResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id'               => $this->id,
            'status'           => $this->status?->value ?? $this->status,
            'start_date'       => $this->start_date?->toDateString(),
            'end_date'         => $this->end_date?->toDateString(),
            'payment_provider' => $this->payment_provider?->value ?? $this->payment_provider,
            'plan'             => $this->whenLoaded('plan', fn () => new SubscriptionPlanResource($this->plan)),
        ];
    }
}
