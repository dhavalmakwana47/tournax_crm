<?php

declare(strict_types=1);

namespace App\Http\Resources\Tournament;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class TournamentResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id'                   => $this->id,
            'game_id'              => $this->game_id,
            'game'                 => $this->whenLoaded('game', fn () => [
                'id'   => $this->game->id,
                'name' => $this->game->name,
            ]),
            'name'                 => $this->name,
            'slug'                 => $this->slug,
            'obs_token'            => $this->obs_token,
            'description'          => $this->description,
            'mode'                 => $this->mode?->value ?? $this->mode,
            'tournament_type'      => $this->tournament_type?->value ?? $this->tournament_type,
            'status'               => $this->status?->value ?? $this->status,
            'max_teams'            => $this->max_teams,
            'max_players_per_team' => $this->max_players_per_team,
            'start_date'           => $this->start_date?->toISOString(),
            'end_date'             => $this->end_date?->toISOString(),
            'settings'             => $this->whenLoaded('settings', fn () => [
                'registration_start' => $this->settings->registration_start?->toISOString(),
                'registration_end'   => $this->settings->registration_end?->toISOString(),
                'check_in_enabled'   => $this->settings->check_in_enabled,
                'allow_substitute'   => $this->settings->allow_substitute,
                'auto_qualify'       => $this->settings->auto_qualify,
                'leaderboard_type'   => $this->settings->leaderboard_type?->value ?? $this->settings->leaderboard_type,
                'rules'              => $this->settings->rules,
            ]),
            'stages'               => $this->whenLoaded('stages', function () {
                $total     = $this->stages->count();
                $completed = $this->stages->where('status', \App\Enums\StageStatus::Completed)->count();

                return [
                    'total'                => $total,
                    'completed'            => $completed,
                    'completed_percentage' => $total > 0 ? round(($completed / $total) * 100, 2) : 0,
                ];
            }),
            'created_by'           => $this->created_by,
            'created_at'           => $this->created_at?->toISOString(),
        ];
    }
}
