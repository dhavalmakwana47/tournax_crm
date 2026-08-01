<?php

declare(strict_types=1);

namespace App\Http\Resources\Tournament;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class LeaderboardResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id'              => $this->id,
            'team_id'         => $this->team_id,
            'team_name'        => $this->team?->name,
            'team_short_name'  => $this->team?->short_name,
            'team_logo'        => $this->team?->logo,
            'matches'         => $this->matches ?? 1,
            'placement_points'      => $this->placement_points ?? 0,
            'wins'            => $this->wins ?? ($this->rank === 1 ? 1 : 0),
            'kills'           => $this->kills??0,
            'points'          => $this->points ?? $this->total_points,
            'rank'            => $this->rank,
        ];
    }
}
