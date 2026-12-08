<?php

declare(strict_types=1);

namespace App\Http\Requests\Tournament;

use App\Models\Group;
use Illuminate\Foundation\Http\FormRequest;

class ResetGroupSeedingRequest extends FormRequest
{
    public function authorize(): bool
    {
        $groupId = $this->input('group_id');
        if (! $groupId) {
            return false;
        }

        $group = Group::with('round.stage.tournament')->find((int) $groupId);

        return $group !== null && (int) $group->round?->stage?->tournament?->created_by === (int) $this->user()?->id;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'group_id' => ['required', 'integer', 'exists:groups,id'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'group_id.required' => 'Please select a lobby group to reset.',
            'group_id.exists'   => 'The selected lobby group could not be found.',
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'group_id' => 'lobby group',
        ];
    }
}

