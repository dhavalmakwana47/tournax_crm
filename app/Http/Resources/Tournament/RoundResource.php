<?php

declare(strict_types=1);

namespace App\Http\Resources\Tournament;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class RoundResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id'               => $this->id,
            'stage_id'         => $this->stage_id,
            'name'             => $this->name,
            'description'      => $this->description,
            'round_number'     => $this->round_number,
            'number_of_groups' => $this->number_of_groups,
            'status'           => $this->status->value,
            'start_at'         => $this->start_at?->toISOString(),
            'end_at'           => $this->end_at?->toISOString(),
            'groups_count'     => $this->groups_count ?? 0,
            'groups'           => GroupResource::collection($this->whenLoaded('groups')),
            'created_at'       => $this->created_at,
        ];
    }
}
