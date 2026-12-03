<?php

declare(strict_types=1);

namespace App\Http\Requests\Tournament;

use App\Models\PointSystem;
use Illuminate\Foundation\Http\FormRequest;

class UpdatePointSystemRequest extends FormRequest
{
    public function authorize(): bool
    {
        $id = $this->input('point_system_id');

        if (! $id) {
            return false;
        }

        $pointSystem = PointSystem::with('group.round.stage.tournament')->find($id);

        if ($pointSystem === null) {
            return false;
        }

        if ($pointSystem->group_id) {
            return $pointSystem->group->round->stage->tournament->created_by === $this->user()->id;
        }

        return $this->user()->hasRole('Super Admin');
    }

    public function rules(): array
    {
        return [
            'point_system_id'         => ['required', 'integer', 'exists:point_systems,id'],
            'group_id'                => ['sometimes', 'nullable', 'integer', 'exists:groups,id'],
            'name'                    => ['sometimes', 'string', 'max:100'],
            'code'                    => ['sometimes', 'string', 'max:50'],
            'kill_point'              => ['sometimes', 'integer', 'min:0'],
            'description'             => ['sometimes', 'nullable', 'string'],
            'is_default'              => ['sometimes', 'boolean'],
            'status'                  => ['sometimes', 'boolean'],
            'rules'                   => ['sometimes', 'array', 'min:1'],
            'rules.*.placement'       => ['required_with:rules', 'integer', 'min:1'],
            'rules.*.placement_points' => ['required_with:rules', 'integer', 'min:0'],
        ];
    }
}
