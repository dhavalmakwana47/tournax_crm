<?php

declare(strict_types=1);

namespace App\Http\Requests\Tournament;

use App\Models\Group;
use Illuminate\Foundation\Http\FormRequest;

class BulkAssignGroupTeamsRequest extends FormRequest
{
    public function authorize(): bool
    {
        $groupId = $this->input('group_id');

        if (! $groupId) {
            return false;
        }

        $group = Group::with('round.stage.tournament')->find($groupId);

        return $group !== null && (int) $group->round?->stage?->tournament?->created_by === (int) $this->user()->id;
    }

    public function rules(): array
    {
        return [
            'group_id'   => ['required', 'integer', 'exists:groups,id'],
            'team_ids'   => ['required', 'array', 'min:1'],
            'team_ids.*' => ['required', 'integer', 'exists:teams,id'],
        ];
    }

    public function messages(): array
    {
        return [
            'team_ids.required' => 'Please select at least one squad to assign.',
            'team_ids.min'      => 'Please select at least one squad to assign.',
        ];
    }
}

