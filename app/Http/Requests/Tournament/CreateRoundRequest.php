<?php

declare(strict_types=1);

namespace App\Http\Requests\Tournament;

use App\Enums\RoundStatus;
use App\Models\Stage;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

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
            'name'             => ['required', 'string', 'max:50'],
            'description'      => ['nullable', 'string', 'max:1000'],
            'round_number'     => ['sometimes', 'integer', 'min:1', 'max:99'],
            'number_of_groups' => ['sometimes', 'integer', 'min:1', 'max:99'],
            'status'           => ['sometimes', Rule::enum(RoundStatus::class)],
            'start_at'         => ['nullable', 'date'],
            'end_at'           => ['nullable', 'date', 'after_or_equal:start_at'],
        ];
    }

    public function messages(): array
    {
        return [
            'stage_id.exists'       => 'The selected stage is invalid.',
            'round_number.in'       => 'Please provide a valid round number.',
            'number_of_groups.in'   => 'Please provide a valid number of groups.',
            'end_at.after_or_equal' => 'End date & time must be on or after the start date & time.',
        ];
    }
}
