<?php

declare(strict_types=1);

namespace App\Http\Resources\Tournament;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class MatchResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id'           => $this->id,
            'group_id'     => $this->group_id,
            'match_number' => $this->match_number,
            'name'         => $this->name,
            'map'               => $this->map,
            'room_id'           => $this->room_id,
            'room_password'     => $this->room_password,
            'room_published_at' => $this->room_published_at,
            'scheduled_at'      => $this->scheduled_at,
            'started_at'   => $this->started_at,
            'ended_at'     => $this->ended_at,
            'status'       => $this->status->value,
            'created_at'   => $this->created_at,
            'teams'        => $this->whenLoaded('teams', function () {
                return $this->teams->sortBy(fn ($team) => $team->pivot?->slot)->values()->map(function ($team) {
                    return [
                        'id'         => $team->id,
                        'name'       => $team->name,
                        'short_name' => $team->short_name,
                        'logo'       => $team->logo,
                        'country'    => $team->country,
                        'slot'       => $team->pivot?->slot,
                        'lane'       => $team->pivot?->lane,
                        'status'     => $team->pivot?->status,
                    ];
                });
            }),
            'results'      => MatchResultsResource::collection($this->whenLoaded('results')),
            'submissions'  => MatchResultSubmissionResource::collection($this->whenLoaded('submissions')),
        ];
    }
}
