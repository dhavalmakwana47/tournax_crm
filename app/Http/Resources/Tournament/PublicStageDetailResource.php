<?php

declare(strict_types=1);

namespace App\Http\Resources\Tournament;

use App\Models\GameMatch;
use App\Models\Group;
use App\Models\MatchResult;
use App\Models\QualificationRule;
use App\Models\Round;
use App\Models\Stage;
use App\Models\Team;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin Stage */
class PublicStageDetailResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id'                  => $this->id,
            'name'                => $this->name,
            'description'         => $this->description,
            'stage_type'          => $this->stage_type?->value ?? $this->stage_type,
            'order'               => $this->order,
            'status'              => $this->status?->value ?? $this->status,
            'start_at'            => $this->start_at?->toISOString(),
            'end_at'              => $this->end_at?->toISOString(),
            'qualification_rules' => $this->relationLoaded('qualificationRulesFrom')
                ? $this->qualificationRulesFrom->map(static fn (QualificationRule $rule): array => [
                    'id'             => $rule->id,
                    'to_stage_id'    => $rule->to_stage_id,
                    'to_stage_name'  => $rule->relationLoaded('toStage') ? $rule->toStage?->name : null,
                    'top_n'          => $rule->top_n,
                    'minimum_points' => $rule->minimum_points,
                    'minimum_rank'   => $rule->minimum_rank,
                    'rule_type'      => $rule->rule_type?->value ?? $rule->rule_type,
                ])->values()->all()
                : [],
            'rounds'              => $this->relationLoaded('rounds')
                ? $this->rounds->map(static fn (Round $round): array => [
                    'id'               => $round->id,
                    'name'             => $round->name,
                    'description'      => $round->description,
                    'round_number'     => $round->round_number,
                    'number_of_groups' => $round->number_of_groups,
                    'status'           => $round->status?->value ?? $round->status,
                    'start_at'         => $round->start_at?->toISOString(),
                    'end_at'           => $round->end_at?->toISOString(),
                    'groups'           => $round->relationLoaded('groups')
                        ? $round->groups->map(static fn (Group $group): array => [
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
                                    'top_three'    => $match->relationLoaded('results')
                                        ? $match->results
                                            ->sortBy('rank')
                                            ->take(3)
                                            ->map(static fn (MatchResult $result): array => [
                                                'rank'       => $result->rank,
                                                'team_name'  => $result->relationLoaded('team') ? $result->team?->name : null,
                                                'short_name' => $result->relationLoaded('team') ? $result->team?->short_name : null,
                                                'points'     => $result->total_points,
                                                'kills'      => $result->kills,
                                            ])->values()->all()
                                        : [],
                                ])->values()->all()
                                : [],
                        ])->values()->all()
                        : [],
                ])->values()->all()
                : [],
        ];
    }
}

