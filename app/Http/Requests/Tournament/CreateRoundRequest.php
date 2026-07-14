<?php

declare(strict_types=1);

namespace App\Http\Requests\Tournament;

use App\Models\Stage;
use Illuminate\Foundation\Http\FormRequest;

class CreateRoundRequest extends FormRequest
{
    public function authorize(): bool
    {
        $stageId = $this->input('stage_id');

        if (! $stageId) {
            return false;
        }

        $stage = Stage::with('tournament')->find($stageId);

        return $stage !== null && $stage->tournament->created_by === $this->user()->id;
    }

    public function rules(): array
    {
        return [
            'stage_id'         => ['required', 'integer', 'exists:stages,id'],
            'name'             => ['required', 'string', 'max:100'],
            'round_number'     => ['sometimes', 'integer', 'min:1'],
            'number_of_groups' => ['sometimes', 'integer', 'min:1'],
        ];
    }
}
