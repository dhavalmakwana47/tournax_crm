<?php

declare(strict_types=1);

namespace App\Http\Requests\Tournament;

use App\Enums\RoundStatus;
use App\Models\Round;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateRoundRequest extends FormRequest
{
    public function authorize(): bool
    {
        $roundId = $this->input('round_id');

        if (! $roundId) {
            return false;
        }

        $round = Round::with('stage.tournament')->find($roundId);

        return $round !== null && $round->stage->tournament->created_by === $this->user()->id;
    }

    public function rules(): array
    {
        return [
            'round_id'         => ['required', 'integer', 'exists:rounds,id'],
            'name'             => ['sometimes', 'string', 'max:50'],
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
            'end_at.after_or_equal' => 'End date & time must be on or after the start date & time.',
        ];
    }
}
