<?php

declare(strict_types=1);

namespace App\Http\Requests\Tournament;

use App\Models\Group;
use App\Models\Round;
use Illuminate\Foundation\Http\FormRequest;

class GenerateMatchesRequest extends FormRequest
{
    public function authorize(): bool
    {
        if ($this->filled('group_id')) {
            $group = Group::with('round.stage.tournament')->find($this->input('group_id'));

            return $group !== null && (int) $group->round?->stage?->tournament?->created_by === (int) $this->user()->id;
        }

        if ($this->filled('round_id')) {
            $round = Round::with('stage.tournament')->find($this->input('round_id'));

            return $round !== null && (int) $round->stage?->tournament?->created_by === (int) $this->user()->id;
        }

        return false;
    }

    public function rules(): array
    {
        return [
            'group_id'         => ['nullable', 'integer', 'exists:groups,id', 'required_without:round_id'],
            'round_id'         => ['nullable', 'integer', 'exists:rounds,id', 'required_without:group_id'],
            'count'            => ['required', 'integer', 'min:1', 'max:12'],
            'maps'             => ['sometimes', 'array', 'min:1'],
            'maps.*'           => ['required', 'string', 'max:100'],
            'start_at'         => ['nullable', 'date'],
            'interval_minutes' => ['sometimes', 'integer', 'min:5', 'max:1440'],
        ];
    }

    public function messages(): array
    {
        return [
            'group_id.required_without' => 'Select a lobby group or round to schedule matches.',
            'round_id.required_without' => 'Select a lobby group or round to schedule matches.',
        ];
    }
}

