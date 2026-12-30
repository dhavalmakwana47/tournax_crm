<?php

declare(strict_types=1);

namespace App\Http\Resources\Tournament;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class GroupResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id'            => $this->id,
            'round_id'      => $this->round_id,
            'name'          => $this->name,
            'description'   => $this->description,
            'display_order' => $this->display_order,
            'status'        => $this->status->value,
            'start_at'      => $this->start_at?->toISOString(),
            'end_at'        => $this->end_at?->toISOString(),
            'created_at'    => $this->created_at,
            'teams'         => $this->whenLoaded('teams', function () {
                return $this->teams->map(function ($team) {
                    return [
                        'id'         => $team->id,
                        'name'       => $team->name,
                        'short_name' => $team->short_name,
                        'logo'       => $team->logo,
                        'country'    => $team->country,
                        'seed'       => $team->pivot?->seed,
                        'joined_at'  => $team->pivot?->joined_at,
                    ];
                });
            }),
            'matches'       => MatchResource::collection($this->whenLoaded('matches')),
            'point_systems' => PointSystemResource::collection($this->whenLoaded('pointSystems')),
        ];
    }
}
