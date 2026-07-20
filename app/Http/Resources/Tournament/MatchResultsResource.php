<?php

declare(strict_types=1);

namespace App\Http\Resources\Tournament;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class MatchResultsResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        $playerResults = $this->match && $this->match->playerResults
            ? $this->match->playerResults->where('team_id', $this->team_id)->values()
            : collect();

        return [
            'id'               => $this->id,
            'match_id'         => $this->match_id,
            'team_id'          => $this->team_id,
            'team_name'        => $this->team?->name,
            'team_short_name'  => $this->team?->short_name,
            'rank'             => $this->rank,
            'placement_points' => $this->placement_points,
            'kill_points'      => $this->kill_points,
            'bonus_points'     => $this->bonus_points,
            'penalty_points'   => $this->penalty_points,
            'total_points'     => $this->total_points,
            'kills'            => $this->kills,
            'survival_time'    => $this->survival_time,
            'players'          => $playerResults->map(function ($playerResult) {
                return [
                    'id'            => $playerResult->id,
                    'player_id'     => $playerResult->player_id,
                    'player_name'   => $playerResult->player?->name,
                    'kills'         => $playerResult->kills,
                    'assists'       => $playerResult->assists,
                    'damage'        => $playerResult->damage,
                    'headshots'     => $playerResult->headshots,
                    'revives'       => $playerResult->revives,
                    'healing'       => $playerResult->healing,
                    'survival_time' => $playerResult->survival_time,
                    'finishes'      => $playerResult->finishes,
                ];
            }),
        ];
    }
}
