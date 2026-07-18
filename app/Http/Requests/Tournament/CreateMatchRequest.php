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

    public function rules(): array
    {
        return [
            'group_id'     => ['required', 'integer', 'exists:groups,id'],
            'match_number' => ['required', 'integer', 'min:1'],
            'name'         => ['sometimes', 'nullable', 'string', 'max:255'],
            'map'          => ['sometimes', 'nullable', 'string', 'max:255'],
            'scheduled_at' => ['sometimes', 'nullable', 'date'],
            'status'       => ['sometimes', Rule::enum(MatchStatus::class)],
        ];
    }
}
