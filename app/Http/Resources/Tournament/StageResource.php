<?php

declare(strict_types=1);

namespace App\Http\Resources\Tournament;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class StageResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id'            => $this->id,
            'name'          => $this->name,
            'stage_type'    => $this->stage_type->value,
            'order'         => $this->order,
            'status'        => $this->status->value,
            'teams_count'   => $this->teams_count ?? 0,
            'rounds_count'  => $this->rounds_count ?? 0,
            'matches_count' => $this->matches_count ?? 0,
            'rounds'        => RoundResource::collection($this->whenLoaded('rounds')),
            'created_at'    => $this->created_at,
        ];
    }
}
