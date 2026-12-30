<?php

declare(strict_types=1);

namespace App\Http\Requests\Tournament;

use App\Enums\StageStatus;
use App\Enums\StageType;
use App\Models\Stage;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateStageRequest extends FormRequest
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
            'stage_id'    => ['required', 'integer', 'exists:stages,id'],
            'name'        => ['sometimes', 'string', 'max:100'],
            'description' => ['nullable', 'string', 'max:1000'],
            'stage_type'  => ['sometimes', Rule::enum(StageType::class)],
            'order'       => ['sometimes', 'integer', 'min:1'],
            'status'      => ['sometimes', Rule::enum(StageStatus::class)],
            'start_at'    => ['nullable', 'date'],
            'end_at'      => ['nullable', 'date', 'after_or_equal:start_at'],
        ];
    }

    public function messages(): array
    {
        return [
            'end_at.after_or_equal' => 'End date & time must be on or after the start date & time.',
        ];
    }
}
