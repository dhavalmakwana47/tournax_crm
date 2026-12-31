<?php

declare(strict_types=1);

namespace App\Http\Resources\Tournament;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class PlayerLeaderboardResource extends JsonResource
{
    /** @return array<string, mixed> */
    public function toArray(Request $request): array
    {
        $matches = max(1, (int) ($this->matches ?? 1));
        $kills   = (int) ($this->kills ?? 0);
        $damage  = (int) ($this->damage ?? 0);
        $rank    = (int) ($this->rank ?? 1);

        $hasStats = $kills > 0
            || $damage > 0
            || (int) ($this->assists ?? 0) > 0
            || (int) ($this->headshots ?? 0) > 0
            || (int) ($this->revives ?? 0) > 0
            || (int) ($this->survival_time ?? 0) > 0;

        return [
            'rank'             => $rank,
            'is_mvp'           => $rank === 1 && $hasStats,
            'player_id'        => (int) $this->player_id,
            'player_name'      => (string) ($this->player_name ?? 'Unknown'),
            'player_uid'       => $this->player_uid,
            'player_role'      => $this->player_role,
            'team_id'          => (int) $this->team_id,
            'team_name'        => (string) ($this->team_name ?? ''),
            'team_short_name'  => $this->team_short_name,
            'team_logo'        => $this->team_logo,
            'matches'          => (int) ($this->matches ?? 0),
            'kills'            => $kills,
            'finishes'         => (int) ($this->finishes ?? $kills),
            'assists'          => (int) ($this->assists ?? 0),
            'damage'           => $damage,
            'headshots'        => (int) ($this->headshots ?? 0),
            'revives'          => (int) ($this->revives ?? 0),
            'healing'          => (int) ($this->healing ?? 0),
            'survival_time'    => (int) ($this->survival_time ?? 0),
            'avg_kills'        => round($kills / $matches, 2),
            'avg_damage'       => round($damage / $matches, 1),
        ];
    }
}
