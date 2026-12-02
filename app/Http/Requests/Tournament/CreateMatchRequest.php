<?php

declare(strict_types=1);

namespace App\Http\Requests\Tournament;

use App\Models\Group;
use App\Enums\MatchStatus;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class CreateMatchRequest extends FormRequest
{
    public function authorize(): bool
    {
        $groupId = $this->input('group_id');

        if (! $groupId) {
            return false;
        }

        $group = Group::with('round.stage.tournament')->find($groupId);

        return $group !== null && $group->round->stage->tournament->created_by === $this->user()->id;
    }

    protected function prepareForValidation(): void
    {
        $normalized = [];

        foreach (['name', 'map', 'room_id', 'room_password', 'scheduled_at'] as $field) {
            if ($this->has($field) && $this->input($field) === '') {
                $normalized[$field] = null;
            }
        }

        if ($normalized !== []) {
            $this->merge($normalized);
        }
    }

    public function rules(): array
    {
        return [
            'group_id'     => ['required', 'integer', 'exists:groups,id'],
            'match_number' => [
                'required',
                'integer',
                'min:1',
                'max:99',
                Rule::unique('matches', 'match_number')->where(function ($query) {
                    return $query->where('group_id', $this->input('group_id'));
                })
            ],
            'name'          => ['sometimes', 'nullable', 'string', 'max:255'],
            'map'           => ['sometimes', 'nullable', 'string', 'max:255'],
            'room_id'       => ['sometimes', 'nullable', 'string', 'max:64'],
            'room_password' => ['sometimes', 'nullable', 'string', 'max:64'],
            'publish_room'  => ['sometimes', 'boolean'],
            'scheduled_at'  => ['sometimes', 'nullable', 'date'],
            'status'       => ['sometimes', Rule::enum(MatchStatus::class)],
        ];
    }

    public function messages(): array
    {
        return [
            'match_number.unique' => 'Match number already exists for this group.',
        ];
    }
}
