<?php

declare(strict_types=1);

namespace App\Http\Resources\Tournament;

use App\Models\GameMatch;
use App\Models\Group;
use App\Models\OrganizationLink;
use App\Models\Player;
use App\Models\PointSystemRule;
use App\Models\QualificationRule;
use App\Models\Round;
use App\Models\Stage;
use App\Models\Team;
use App\Models\Tournament;
use App\Models\TournamentTeam;
use App\Services\TournamentRegistrationService;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin Tournament */
class PublicTournamentDetailResource extends JsonResource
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
                'allow_substitute'          => (bool) $this->settings->allow_substitute,
                'auto_qualify'              => (bool) $this->settings->auto_qualify,
                'leaderboard_type'          => $this->settings->leaderboard_type?->value ?? $this->settings->leaderboard_type,
                'rules'                     => $this->settings->rules,
            ]),
            'registration'           => $this->whenLoaded('settings', fn () => app(TournamentRegistrationService::class)->registrationSummary($this->resource)),
            'organizer'              => [
                'name'         => $this->creator?->name,
                'organization' => $organization ? [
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
            'participants'           => $this->whenLoaded('tournamentTeams', fn () => $this->tournamentTeams
                ->filter(static fn (TournamentTeam $entry): bool => $entry->team !== null)
                ->map(static fn (TournamentTeam $entry): array => [
                    'id'            => $entry->team->id,
                    'name'          => $entry->team->name,
                    'short_name'    => $entry->team->short_name,
                    'country'       => $entry->team->country,
                    'seed'          => $entry->seed,
                    'status'        => $entry->status?->value ?? $entry->status,
                    'registered_at' => $entry->registered_at?->toISOString(),
                    'players'       => $entry->team->relationLoaded('players')
                        ? $entry->team->players->map(static fn (Player $player): array => [
                            'id'   => $player->id,
                            'name' => $player->name,
                            'role' => $player->role?->value ?? $player->role,
                        ])->values()->all()
                        : [],
                ])->values()->all()),
            'stages'                 => $this->whenLoaded('stages', fn () => $this->stages->map(
                static fn (Stage $stage): array => [
                    'id'                  => $stage->id,
                    'name'                => $stage->name,
                    'description'         => $stage->description,
                    'stage_type'          => $stage->stage_type?->value ?? $stage->stage_type,
                    'order'               => $stage->order,
                    'status'              => $stage->status?->value ?? $stage->status,
                    'start_at'            => $stage->start_at?->toISOString(),
                    'end_at'              => $stage->end_at?->toISOString(),
                    'qualification_rules' => $stage->relationLoaded('qualificationRulesFrom')
                        ? $stage->qualificationRulesFrom->map(static fn (QualificationRule $rule): array => [
                            'id'             => $rule->id,
                            'to_stage_id'    => $rule->to_stage_id,
                            'to_stage_name'  => $rule->relationLoaded('toStage') ? $rule->toStage?->name : null,
                            'top_n'          => $rule->top_n,
                            'minimum_points' => $rule->minimum_points,
                            'minimum_rank'   => $rule->minimum_rank,
                            'rule_type'      => $rule->rule_type?->value ?? $rule->rule_type,
                        ])->values()->all()
                        : [],
                    'rounds'              => $stage->relationLoaded('rounds')
                        ? $stage->rounds->map(static fn (Round $round): array => [
                            'id'               => $round->id,
                            'name'             => $round->name,
                            'description'      => $round->description,
                            'round_number'     => $round->round_number,
                            'number_of_groups' => $round->number_of_groups,
                            'status'           => $round->status?->value ?? $round->status,
                            'start_at'         => $round->start_at?->toISOString(),
                            'end_at'           => $round->end_at?->toISOString(),
                            'groups'           => $round->relationLoaded('groups')
                                ? $round->groups->map(static function (Group $group): array {
                                    $pointSystem = $group->relationLoaded('pointSystems')
                                        ? $group->pointSystems->first()
                                        : null;

                                    return [
                                        'id'            => $group->id,
                                        'name'          => $group->name,
                                        'description'   => $group->description,
                                        'display_order' => $group->display_order,
                                        'status'        => $group->status?->value ?? $group->status,
                                        'start_at'      => $group->start_at?->toISOString(),
                                        'end_at'        => $group->end_at?->toISOString(),
                                        'teams_count'   => $group->relationLoaded('teams') ? $group->teams->count() : 0,
                                        'teams'         => $group->relationLoaded('teams')
                                            ? $group->teams->map(static fn (Team $team): array => [
                                                'id'         => $team->id,
                                                'name'       => $team->name,
                                                'short_name' => $team->short_name,
                                                'seed'       => $team->pivot?->seed,
                                            ])->values()->all()
                                            : [],
                                        'matches'       => $group->relationLoaded('matches')
                                            ? $group->matches->map(static fn (GameMatch $match): array => [
                                                'id'           => $match->id,
                                                'match_number' => $match->match_number,
                                                'name'         => $match->name,
                                                'map'          => $match->map,
                                                'scheduled_at' => $match->scheduled_at?->toISOString(),
                                                'status'       => $match->status?->value ?? $match->status,
                                            ])->values()->all()
                                            : [],
                                        'point_system'  => $pointSystem ? [
                                            'name'       => $pointSystem->name,
                                            'kill_point' => $pointSystem->kill_point,
                                            'rules'      => $pointSystem->relationLoaded('rules')
                                                ? $pointSystem->rules->map(static fn (PointSystemRule $rule): array => [
                                                    'placement'        => $rule->placement,
                                                    'placement_points' => $rule->placement_points,
                                                ])->values()->all()
                                                : [],
                                        ] : null,
                                    ];
                                })->values()->all()
                                : [],
                        ])->values()->all()
                        : [],
                ],
            )->values()->all()),
        ];
    }
}

