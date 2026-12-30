<?php

declare(strict_types=1);

namespace App\Http\Requests\Tournament;

use App\Models\Group;
use App\Enums\GroupStatus;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateGroupRequest extends FormRequest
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

    public function rules(): array
    {
        return [
            'group_id'      => ['required', 'integer', 'exists:groups,id'],
            'name'          => ['sometimes', 'string', 'max:10'],
            'description'   => ['nullable', 'string', 'max:1000'],
            'display_order' => ['sometimes', 'integer', 'min:1'],
            'status'        => ['sometimes', Rule::enum(GroupStatus::class)],
            'start_at'      => ['nullable', 'date'],
            'end_at'        => ['nullable', 'date', 'after_or_equal:start_at'],
        ];
    }

    public function messages(): array
    {
        return [
            'end_at.after_or_equal' => 'End date & time must be on or after the start date & time.',
        ];
    }
}
