<?php

declare(strict_types=1);

namespace App\Http\Requests\Tournament;

use App\Models\Group;
use Illuminate\Foundation\Http\FormRequest;

class CreatePointSystemRequest extends FormRequest
{
    public function authorize(): bool
    {
        $groupId = $this->input('group_id');

        if ($groupId) {
            $group = Group::with('round.stage.tournament')->find($groupId);
            return $group !== null && $group->round->stage->tournament->created_by === $this->user()->id;
        }

        // If creating a default/global point system, require Super Admin
        return $this->user()->hasRole('Super Admin');
    }

    public function rules(): array
    {
        return [
            'group_id'                => ['sometimes', 'nullable', 'integer', 'exists:groups,id'],
            'name'                    => ['required', 'string', 'max:100'],
            'code'                    => ['required', 'string', 'max:50'],
            'kill_point'              => ['required', 'numeric', 'min:0'],
            'description'             => ['sometimes', 'nullable', 'string'],
            'is_default'              => ['sometimes', 'boolean'],
            'status'                  => ['sometimes', 'boolean'],
            'rules'                   => ['required', 'array', 'min:1'],
            'rules.*.placement'       => ['required', 'integer', 'min:1'],
            'rules.*.placement_points' => ['required', 'numeric', 'min:0'],
        ];
    }
}
