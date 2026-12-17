<?php

declare(strict_types=1);

namespace App\Http\Requests\Tournament;

use App\Enums\MatchStatus;
use App\Enums\MatchType;
use App\Models\GameMatch;
use App\Models\Group;
use App\Support\OrganizerMatchAuthorization;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class UpdateMatchRequest extends FormRequest
{
    protected $match;

    public function authorize(): bool
    {
        $matchId = $this->input('match_id');

        if (! $matchId) {
            return false;
        }

        $match = GameMatch::with([
            'group.round.stage.tournament',
            'scrimSession.series',
        ])->find($matchId);
        $this->match = $match;

        return $match !== null && OrganizerMatchAuthorization::owns($match, $this->user());
    }

    protected function prepareForValidation(): void
    {
        $normalized = [];

        foreach (['name', 'map', 'room_id', 'room_password', 'scheduled_at', 'started_at', 'ended_at'] as $field) {
            if ($this->has($field) && $this->input($field) === '') {
                $normalized[$field] = null;
            }
        }

        if ($this->has('group_ids') && is_array($this->input('group_ids'))) {
            $normalized['group_ids'] = array_values(array_unique(array_map(
                static fn ($id): int => (int) $id,
                $this->input('group_ids'),
            )));
        }

        if ($normalized !== []) {
            $this->merge($normalized);
        }
    }

    public function rules(): array
    {
        $unique = Rule::unique('matches', 'match_number')->ignore($this->match?->id);

        if ($this->match?->isScrimMatch()) {
            $unique->where('scrim_session_id', $this->match->scrim_session_id);
        } else {
            $unique->where('group_id', $this->match?->group_id);
        }

        return [
            'match_id'     => ['required', 'integer', 'exists:matches,id'],
            'match_number' => ['required', 'integer', 'min:1', 'max:99', $unique],
            'group_ids'    => ['sometimes', 'array', 'min:1'],
            'group_ids.*'  => ['integer', 'exists:groups,id'],
            'match_type'   => ['sometimes', Rule::enum(MatchType::class)],
            'name'          => ['sometimes', 'nullable', 'string', 'max:255'],
            'map'           => ['sometimes', 'nullable', 'string', 'max:255'],
            'room_id'       => ['sometimes', 'nullable', 'string', 'max:64'],
            'room_password' => ['sometimes', 'nullable', 'string', 'max:64'],
            'publish_room'  => ['sometimes', 'boolean'],
            'scheduled_at'  => ['sometimes', 'nullable', 'date'],
            'started_at'   => ['sometimes', 'nullable', 'date'],
            'ended_at'     => ['sometimes', 'nullable', 'date'],
            'status'       => ['sometimes', Rule::enum(MatchStatus::class)],
        ];
    }

    public function withValidator(Validator $validator): void
    {
        $validator->after(function (Validator $validator): void {
            if ($validator->errors()->isNotEmpty() || ! $this->has('group_ids')) {
                return;
            }

            if ($this->match === null || $this->match->isScrimMatch()) {
                $validator->errors()->add('group_ids', 'Lobby groups can only be updated on tournament matches.');

                return;
            }

            $roundId = (int) ($this->match->group?->round_id ?? 0);
            $groupIds = array_map('intval', (array) $this->input('group_ids', []));

            $groups = Group::query()
                ->whereIn('id', $groupIds)
                ->get(['id', 'round_id']);

            if ($groups->count() !== count($groupIds)) {
                $validator->errors()->add('group_ids', 'One or more selected groups were not found.');

                return;
            }

            $outsideRound = $groups->first(static fn (Group $g): bool => (int) $g->round_id !== $roundId);
            if ($outsideRound !== null) {
                $validator->errors()->add('group_ids', 'All selected groups must belong to the same round as this match.');
            }
        });
    }

    public function messages(): array
    {
        return [
            'group_ids.min' => 'Select at least one lobby group.',
        ];
    }
}
