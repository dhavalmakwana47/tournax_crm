<?php

declare(strict_types=1);

namespace App\Http\Requests\Tournament;

use App\Models\Group;
use App\Models\Round;
use Illuminate\Foundation\Http\FormRequest;

class StoreWebPointSystemRequest extends FormRequest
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
            'group_id'                 => ['nullable', 'integer', 'exists:groups,id', 'required_without:round_id'],
            'round_id'                 => ['nullable', 'integer', 'exists:rounds,id', 'required_without:group_id'],
            'name'                     => ['required', 'string', 'max:100'],
            'code'                     => ['nullable', 'string', 'max:50'],
            'kill_point'               => ['required', 'numeric', 'min:0', 'max:100'],
            'description'              => ['nullable', 'string', 'max:500'],
            'status'                   => ['sometimes', 'boolean'],
            'rules'                    => ['required', 'array', 'min:1'],
            'rules.*.placement'        => ['required', 'integer', 'min:1', 'max:100', 'distinct'],
            'rules.*.placement_points' => ['required', 'numeric', 'min:0', 'max:1000'],
        ];
    }

    public function messages(): array
    {
        return [
            'group_id.required_without' => 'Select a lobby group or round to assign this point system.',
            'round_id.required_without' => 'Select a lobby group or round to assign this point system.',
            'rules.required'            => 'Add at least one placement rank rule.',
            'rules.*.placement.distinct' => 'Each placement rank must be unique.',
        ];
    }
}

