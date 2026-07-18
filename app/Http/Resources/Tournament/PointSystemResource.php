<?php

declare(strict_types=1);

namespace App\Http\Resources\Tournament;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class PointSystemResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id'          => $this->id,
            'group_id'    => $this->group_id,
            'name'        => $this->name,
            'code'        => $this->code,
            'kill_point'  => $this->kill_point,
            'description' => $this->description,
            'is_default'  => $this->is_default,
            'status'      => $this->status,
            'created_at'  => $this->created_at,
            'rules'       => $this->whenLoaded('rules', function () {
                return $this->rules->map(function ($rule) {
                    return [
                        'id'               => $rule->id,
                        'placement'        => $rule->placement,
                        'placement_points' => $rule->placement_points,
                    ];
                });
            }),
        ];
    }
}
