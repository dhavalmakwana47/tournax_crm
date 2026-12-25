<?php

declare(strict_types=1);

namespace App\Http\Resources\Tournament;

use App\Models\OrganizationLink;
use App\Models\Tournament;
use App\Services\TournamentRegistrationService;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin Tournament */
class PublicTournamentResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        $organization = ($this->relationLoaded('creator') && $this->creator?->relationLoaded('organization'))
            ? $this->creator->organization
            : null;

        return [
            'id'                     => $this->id,
            'name'                   => $this->name,
            'slug'                   => $this->slug,
            'description'            => $this->description,
            'whatsapp_number'        => $this->whatsappDigits(),
            'mode'                   => $this->mode?->value ?? $this->mode,
            'tournament_type'        => $this->tournament_type?->value ?? $this->tournament_type,
            'status'                 => $this->status?->value ?? $this->status,
            'max_teams'              => $this->max_teams,
            'max_players_per_team'   => $this->max_players_per_team,
            'registered_teams_count' => (int) ($this->tournament_teams_count ?? 0),
            'stages_count'           => (int) ($this->stages_count ?? 0),
            'start_date'             => $this->start_date?->toISOString(),
            'end_date'               => $this->end_date?->toISOString(),
            'game'                   => $this->whenLoaded('game', fn () => [
                'id'   => $this->game->id,
                'name' => $this->game->name,
            ]),
            'settings'               => $this->whenLoaded('settings', fn () => [
                'registration_start'        => $this->settings->registration_start?->toISOString(),
                'registration_end'          => $this->settings->registration_end?->toISOString(),
                'registration_form_enabled' => (bool) $this->settings->registration_form_enabled,
                'check_in_enabled'          => (bool) $this->settings->check_in_enabled,
                'leaderboard_type'          => $this->settings->leaderboard_type?->value ?? $this->settings->leaderboard_type,
            ]),
            'registration'           => $this->whenLoaded('settings', fn () => app(TournamentRegistrationService::class)->registrationSummary($this->resource)),
            'organizer'              => [
                'name'          => $this->creator?->name,
                'organization'  => $organization ? [
                    'name'          => $organization->name,
                    'contact_email' => $organization->contact_email,
                    'description'   => $organization->description,
                    'logo_url'      => $organization->logoPublicUrl(),
                    'links'         => $organization->relationLoaded('links')
                        ? $organization->links->map(static fn (OrganizationLink $link): array => [
                            'title' => $link->title,
                            'url'   => $link->url,
                        ])->values()->all()
                        : [],
                ] : null,
            ],
        ];
    }
}

