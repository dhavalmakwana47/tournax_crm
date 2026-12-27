<?php

declare(strict_types=1);

namespace App\Http\Resources\Tournament;

use App\Models\OrganizationLink;
use App\Services\TournamentRegistrationService;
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
            'whatsapp_number'      => $this->whatsappDigits(),
            'mode'                 => $this->mode?->value ?? $this->mode,
            'tournament_type'      => $this->tournament_type?->value ?? $this->tournament_type,
            'status'               => $this->status?->value ?? $this->status,
            'max_teams'            => $this->max_teams,
            'max_players_per_team' => $this->max_players_per_team,
            'registered_teams_count' => $this->when(
                array_key_exists('tournament_teams_count', $this->resource->getAttributes()),
                fn (): int => (int) $this->tournament_teams_count,
            ),
            'stages_count'         => $this->when(
                array_key_exists('stages_count', $this->resource->getAttributes()),
                fn (): int => (int) $this->stages_count,
            ),
            'start_date'           => $this->start_date?->toISOString(),
            'end_date'             => $this->end_date?->toISOString(),
            'settings'             => $this->whenLoaded('settings', fn () => [
                'registration_start'        => $this->settings->registration_start?->toISOString(),
                'registration_end'          => $this->settings->registration_end?->toISOString(),
                'registration_form_enabled' => (bool) $this->settings->registration_form_enabled,
                'check_in_enabled'          => $this->settings->check_in_enabled,
                'allow_substitute'          => $this->settings->allow_substitute,
                'auto_qualify'              => $this->settings->auto_qualify,
                'leaderboard_type'          => $this->settings->leaderboard_type?->value ?? $this->settings->leaderboard_type,
                'rules'                     => $this->settings->rules,
            ]),
            'registration'         => $this->whenLoaded('settings', fn () => app(TournamentRegistrationService::class)->registrationSummary($this->resource)),
            'pending_requests_count' => $this->when(
                array_key_exists('pending_requests_count', $this->resource->getAttributes()),
                fn (): int => (int) $this->pending_requests_count,
            ),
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
            'organizer'            => $this->whenLoaded('creator', fn () => [
                'id'                         => $this->creator->id,
                'name'                       => $this->creator->name,
                'organization_name'          => $this->creator->relationLoaded('organization')
                    ? $this->creator->organization?->name
                    : null,
                'organization_contact_email' => $this->creator->relationLoaded('organization')
                    ? $this->creator->organization?->contact_email
                    : null,
                'organization_description'   => $this->creator->relationLoaded('organization')
                    ? $this->creator->organization?->description
                    : null,
                'organization_logo_url'      => $this->creator->relationLoaded('organization')
                    ? $this->creator->organization?->logoPublicUrl()
                    : null,
                'organization_links'         => ($this->creator->relationLoaded('organization')
                    && $this->creator->organization?->relationLoaded('links'))
                    ? $this->creator->organization->links->map(static fn (OrganizationLink $link): array => [
                        'title' => $link->title,
                        'url'   => $link->url,
                    ])->values()->all()
                    : [],
            ]),
            'created_at'           => $this->created_at?->toISOString(),
        ];
    }
}
