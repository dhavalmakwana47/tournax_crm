<?php

declare(strict_types=1);

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class SubscriptionPlanResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id'                       => $this->id,
            'name'                     => $this->name,
            'slug'                     => $this->slug,
            'price'                    => $this->price,
            'actual_price'             => $this->actual_price,
            'one_time_price'           => $this->one_time_price,
            'one_time_actual_price'    => $this->one_time_actual_price,
            'currency'                 => $this->currency,
            'billing_cycle'            => $this->billing_cycle,
            'is_active'                => $this->is_active,
            'max_teams'                => $this->max_teams,
            'max_tournaments'          => $this->max_tournaments,
            'description'              => $this->description,
            'user_subscriptions_count' => $this->whenCounted('userSubscriptions'),
            'features'                 => $this->whenLoaded('features', fn() =>
                $this->features->map(fn($f) => [
                    'id'    => $f->id,
                    'name'  => $f->name,
                    'value' => $f->pivot->value,
                ])
            ),
            'created_at'               => $this->created_at?->toISOString(),
            'updated_at'               => $this->updated_at?->toISOString(),
        ];
    }
}
