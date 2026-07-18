<?php

declare(strict_types=1);

namespace App\Http\Requests\Tournament;

use App\Models\PointSystem;
use Illuminate\Foundation\Http\FormRequest;

class DeletePointSystemRequest extends FormRequest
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
            'point_system_id' => ['required', 'integer', 'exists:point_systems,id'],
        ];
    }
}
