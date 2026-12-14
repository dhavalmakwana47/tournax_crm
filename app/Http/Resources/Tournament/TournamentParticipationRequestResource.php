<?php

declare(strict_types=1);

namespace App\Http\Resources\Tournament;

use App\Models\TournamentParticipationRequest;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin TournamentParticipationRequest */
class TournamentParticipationRequestResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id'               => $this->id,
            'tournament_id'    => $this->tournament_id,
            'user_id'          => $this->user_id,
            'reference_code'   => $this->reference_code,
            'team_name'        => $this->team_name,
            'short_name'       => $this->short_name,
            'country'          => $this->country,
            'captain_name'     => $this->captain_name,
            'captain_avatar'   => $this->relationLoaded('user') ? $this->user?->resolvedAvatarUrl() : null,
            'captain_email'    => $this->captain_email,
            'captain_phone'    => $this->captain_phone,
            'players'          => array_values((array) $this->players),
            'status'           => $this->status?->value ?? $this->status,
            'rejection_reason' => $this->rejection_reason,
            'approved_team_id' => $this->approved_team_id,
            'reviewed_by_name' => $this->relationLoaded('reviewer') ? $this->reviewer?->name : null,
            'reviewed_at'      => $this->reviewed_at?->toISOString(),
            'created_at'       => $this->created_at?->toISOString(),
            'tournament'       => $this->whenLoaded('tournament', fn (): array => [
                'id'                   => $this->tournament->id,
                'name'                 => $this->tournament->name,
                'slug'                 => $this->tournament->slug,
                'mode'                 => $this->tournament->mode?->value ?? $this->tournament->mode,
                'max_teams'            => (int) $this->tournament->max_teams,
                'max_players_per_team' => max(1, (int) $this->tournament->max_players_per_team),
                'joined_teams_count'   => (int) ($this->tournament->tournament_teams_count ?? 0),
            ]),
        ];
    }
}

