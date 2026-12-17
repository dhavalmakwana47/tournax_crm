<?php

declare(strict_types=1);

namespace App\Http\Resources\Tournament;

use App\Enums\PollScope;
use App\Models\TournamentPoll;
use App\Models\TournamentPollOption;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin TournamentPoll */
class TournamentPollResource extends JsonResource
{
    /**
     * @param array<int, int> $userVotedOptionIds
     */
    public function __construct(
        mixed $resource,
        private readonly array $userVotedOptionIds = [],
        private readonly bool $canVote = true,
        private readonly ?string $cannotVoteReason = null,
    ) {
        parent::__construct($resource);
    }

    public function toArray(Request $request): array
    {
        $options = $this->relationLoaded('options') ? $this->options : collect();
        $totalVotes = (int) $options->sum('votes_count');

        return [
            'id' => $this->id,
            'tournament_id' => $this->tournament_id,
            'scrim_series_id' => $this->scrim_series_id,
            'scrim_session_id' => $this->scrim_session_id,
            'title' => $this->title,
            'description' => $this->description,
            'scope' => $this->scope?->value ?? PollScope::Tournament->value,
            'scope_label' => $this->resolveScopeLabel(),
            'stage_id' => $this->stage_id,
            'round_id' => $this->round_id,
            'match_id' => $this->match_id,
            'voter_scope' => $this->voter_scope?->value ?? 'public',
            'voter_scope_label' => $this->voter_scope?->label() ?? 'Open Public',
            'allow_multiple' => (bool) $this->allow_multiple,
            'max_selections' => $this->max_selections,
            'status' => $this->status?->value ?? 'active',
            'is_open' => $this->isOpenForVoting(),
            'opens_at' => $this->opens_at?->toIso8601String(),
            'closes_at' => $this->closes_at?->toIso8601String(),
            'total_votes' => $totalVotes,
            'user_voted_option_id' => $this->userVotedOptionIds[0] ?? null,
            'user_voted_option_ids' => $this->userVotedOptionIds,
            'can_vote' => $this->canVote,
            'cannot_vote_reason' => $this->cannotVoteReason,
            'created_at' => $this->created_at?->toIso8601String(),
            'options' => $options->map(static function (TournamentPollOption $option) use ($totalVotes): array {
                $votes = (int) $option->votes_count;
                $percentage = $totalVotes > 0 ? round(($votes / $totalVotes) * 100, 1) : 0.0;

                return [
                    'id' => $option->id,
                    'label' => $option->label,
                    'team_id' => $option->team_id,
                    'team_tag' => $option->relationLoaded('team') ? $option->team?->short_name : null,
                    'player_id' => $option->player_id,
                    'votes_count' => $votes,
                    'percentage' => $percentage,
                ];
            })->values()->all(),
        ];
    }

    private function resolveScopeLabel(): string
    {
        if ($this->scope === PollScope::Stage && $this->relationLoaded('stage') && $this->stage) {
            return "Stage · {$this->stage->name}";
        }

        if ($this->scope === PollScope::Round && $this->relationLoaded('round') && $this->round) {
            $roundName = $this->round->name ?: "Round {$this->round->round_number}";

            return "Round · {$roundName}";
        }

        if ($this->scope === PollScope::ScrimSession && $this->relationLoaded('scrimSession') && $this->scrimSession) {
            $slotLabel = $this->scrimSession->slotTemplate?->displayLabel() ?? 'Slot';
            $dateLabel = $this->scrimSession->session_date?->format('M d');

            return trim($slotLabel . ($dateLabel ? " ({$dateLabel})" : ''));
        }

        if ($this->scope === PollScope::Match && $this->relationLoaded('match') && $this->match) {
            $matchLabel = $this->match->name ?: "Match {$this->match->match_number}";

            return $this->match->map ? "{$matchLabel} ({$this->match->map})" : $matchLabel;
        }

        if ($this->scrim_series_id !== null) {
            return 'Overall Series';
        }

        return 'Overall Tournament';
    }
}

