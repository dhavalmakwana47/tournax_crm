<?php

declare(strict_types=1);

namespace App\Http\Requests\Tournament;

use App\DTOs\Tournament\UpdateTournamentPollDTO;
use App\Enums\PollScope;
use App\Enums\PollVoterScope;
use Illuminate\Support\Carbon;

class UpdateTournamentPollRequest extends CreateTournamentPollRequest
{
    public function rules(): array
    {
        return array_merge(parent::rules(), [
            'options.*.id' => ['nullable', 'integer', 'min:1'],
        ]);
    }

    public function toUpdateDTO(): UpdateTournamentPollDTO
    {
        $validated = $this->validated();
        $scope = PollScope::from((string) $validated['scope']);

        $options = array_values(array_map(static fn (array $opt): array => [
            'id' => isset($opt['id']) ? (int) $opt['id'] : null,
            'label' => trim((string) $opt['label']),
            'team_id' => isset($opt['team_id']) ? (int) $opt['team_id'] : null,
            'player_id' => isset($opt['player_id']) ? (int) $opt['player_id'] : null,
        ], $validated['options']));

        return new UpdateTournamentPollDTO(
            organizerId: (int) $this->user()->id,
            title: trim((string) $validated['title']),
            description: isset($validated['description']) && trim((string) $validated['description']) !== ''
                ? trim((string) $validated['description'])
                : null,
            scope: $scope,
            voterScope: PollVoterScope::from((string) $validated['voter_scope']),
            allowMultiple: (bool) ($validated['allow_multiple'] ?? false),
            maxSelections: (bool) ($validated['allow_multiple'] ?? false) && isset($validated['max_selections'])
                ? (int) $validated['max_selections']
                : null,
            stageId: $scope === PollScope::Stage && isset($validated['stage_id']) ? (int) $validated['stage_id'] : null,
            roundId: $scope === PollScope::Round && isset($validated['round_id']) ? (int) $validated['round_id'] : null,
            matchId: $scope === PollScope::Match && isset($validated['match_id']) ? (int) $validated['match_id'] : null,
            opensAt: ! empty($validated['opens_at']) ? Carbon::parse((string) $validated['opens_at']) : null,
            closesAt: ! empty($validated['closes_at']) ? Carbon::parse((string) $validated['closes_at']) : null,
            options: $options,
            scrimSessionId: $scope === PollScope::ScrimSession && isset($validated['scrim_session_id']) ? (int) $validated['scrim_session_id'] : null,
        );
    }
}

