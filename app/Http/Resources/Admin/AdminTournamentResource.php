<?php

declare(strict_types=1);

namespace App\Http\Resources\Admin;

use App\Enums\TournamentStatus;
use App\Models\Tournament;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin Tournament */
class AdminTournamentResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        $statusValue = $this->status instanceof TournamentStatus
            ? $this->status->value
            : (string) $this->status;

        return [
            'id'                => $this->id,
            'name'              => $this->name,
            'slug'              => $this->slug,
            'mode'              => $this->mode?->value ?? (string) $this->mode,
            'tournament_type'   => $this->tournament_type?->value ?? (string) $this->tournament_type,
            'status'            => $statusValue,
            'status_label'      => ucfirst($statusValue),
            'game_id'           => $this->game_id,
            'game_name'         => $this->game?->name ?? '—',
            'organizer_name'    => $this->creator?->name ?? 'Unknown',
            'organizer_email'   => $this->creator?->email ?? '',
            'organization_name' => $this->creator?->organization?->name ?? null,
            'teams_count'       => (int) ($this->tournament_teams_count ?? 0),
            'max_teams'         => (int) $this->max_teams,
            'stages_count'      => (int) ($this->stages_count ?? 0),
            'start_date'        => $this->start_date?->toIso8601String(),
            'end_date'          => $this->end_date?->toIso8601String(),
            'created_at'        => $this->created_at?->toIso8601String(),
            'public_url'        => route('tournaments.show', ['slug' => $this->slug]),
        ];
    }
}
