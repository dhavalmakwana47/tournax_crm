<?php

declare(strict_types=1);

namespace App\Http\Requests\Tournament;

use App\Models\Group;
use App\Models\Round;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Validator;

class GenerateRoundRobinMatchesRequest extends FormRequest
{
    public function authorize(): bool
    {
        $roundId = (int) $this->input('round_id');
        if ($roundId <= 0) {
            return false;
        }

        $round = Round::query()->with('stage.tournament')->find($roundId);

        return $round !== null
            && (int) $round->stage->tournament->created_by === (int) $this->user()->id;
    }

    protected function prepareForValidation(): void
    {
        $normalized = [];

        foreach (['map', 'scheduled_at'] as $field) {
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
        return [
            'round_id' => ['required', 'integer', 'exists:rounds,id'],
            'group_ids' => ['required', 'array', 'min:1'],
            'group_ids.*' => ['integer', 'exists:groups,id'],
            'host_group_id' => ['nullable', 'integer', 'exists:groups,id'],
            'map' => ['nullable', 'string', 'max:255'],
            'scheduled_at' => ['nullable', 'date'],
        ];
    }

    public function withValidator(Validator $validator): void
    {
        $validator->after(function (Validator $validator): void {
            if ($validator->errors()->isNotEmpty()) {
                return;
            }

            $roundId = (int) $this->input('round_id');
            $groupIds = array_map('intval', (array) $this->input('group_ids', []));
            $hostGroupId = $this->input('host_group_id') !== null
                ? (int) $this->input('host_group_id')
                : ($groupIds[0] ?? 0);

            $groups = Group::query()
                ->whereIn('id', $groupIds)
                ->get(['id', 'round_id']);

            if ($groups->count() !== count($groupIds)) {
                $validator->errors()->add('group_ids', 'One or more selected groups were not found.');

                return;
            }

            $outsideRound = $groups->first(static fn (Group $g): bool => (int) $g->round_id !== $roundId);
            if ($outsideRound !== null) {
                $validator->errors()->add('group_ids', 'All selected groups must belong to the chosen round.');
            }

            if ($hostGroupId > 0 && ! in_array($hostGroupId, $groupIds, true)) {
                $validator->errors()->add('host_group_id', 'Host group must be one of the selected groups.');
            }
        });
    }

    public function messages(): array
    {
        return [
            'group_ids.required' => 'Select at least one lobby group for round robin.',
            'group_ids.min' => 'Select at least one lobby group for round robin.',
            'round_id.required' => 'Choose a round first.',
        ];
    }
}
