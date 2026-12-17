<?php

declare(strict_types=1);

namespace App\Http\Requests\Tournament;

use App\DTOs\Tournament\CreateTournamentPollDTO;
use App\Enums\PollScope;
use App\Enums\PollVoterScope;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Carbon;
use Illuminate\Validation\Rule;

class CreateTournamentPollRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    public function rules(): array
    {
        return [
            'title' => ['required', 'string', 'min:3', 'max:160'],
            'description' => ['nullable', 'string', 'max:500'],
            'scope' => ['required', Rule::enum(PollScope::class)],
            'voter_scope' => ['required', Rule::enum(PollVoterScope::class)],
            'allow_multiple' => ['sometimes', 'boolean'],
            'max_selections' => ['nullable', 'integer', 'min:2', 'max:32'],
            'stage_id' => ['nullable', 'integer', 'exists:stages,id'],
            'round_id' => ['nullable', 'integer', 'exists:rounds,id'],
            'match_id' => ['nullable', 'integer', 'exists:matches,id'],
            'scrim_session_id' => ['nullable', 'integer', 'exists:scrim_sessions,id'],
            'opens_at' => ['nullable', 'date'],
            'closes_at' => ['nullable', 'date', 'after:opens_at'],
            'options' => ['required', 'array', 'min:2', 'max:32'],
            'options.*.label' => ['required', 'string', 'min:1', 'max:140'],
            'options.*.team_id' => ['nullable', 'integer', 'exists:teams,id'],
            'options.*.player_id' => ['nullable', 'integer', 'exists:players,id'],
        ];
    }

    public function messages(): array
    {
        return [
            'title.required' => 'Please enter a poll question or title.',
            'options.min' => 'Add at least 2 voting options.',
            'options.max' => 'A poll can have at most 32 options.',
            'options.*.label.required' => 'Each voting option requires a label.',
            'closes_at.after' => 'Poll closing time must be after the opening time.',
        ];
    }

    public function attributes(): array
    {
        return [
            'title' => 'poll question',
            'description' => 'poll description',
            'scope' => 'poll scope',
            'voter_scope' => 'voter access rule',
            'stage_id' => 'stage',
            'round_id' => 'round',
            'match_id' => 'match',
            'opens_at' => 'opening time',
            'closes_at' => 'closing time',
            'options' => 'voting options',
        ];
    }

    public function toDTO(): CreateTournamentPollDTO
    {
        $validated = $this->validated();
        $scope = PollScope::from((string) $validated['scope']);

        $options = array_values(array_map(static fn (array $opt): array => [
            'label' => trim((string) $opt['label']),
            'team_id' => isset($opt['team_id']) ? (int) $opt['team_id'] : null,
            'player_id' => isset($opt['player_id']) ? (int) $opt['player_id'] : null,
        ], $validated['options']));

        return new CreateTournamentPollDTO(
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

