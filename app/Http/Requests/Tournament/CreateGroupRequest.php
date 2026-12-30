<?php

declare(strict_types=1);

namespace App\Http\Requests\Tournament;

use App\Models\Round;
use App\Enums\GroupStatus;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class CreateGroupRequest extends FormRequest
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
            'round_id'      => ['required', 'integer', 'exists:rounds,id'],
            'name'          => ['required', 'string', 'max:20'],
            'description'   => ['nullable', 'string', 'max:1000'],
            'display_order' => ['sometimes', 'integer', 'min:1', 'max:99'],
            'status'        => ['sometimes', Rule::enum(GroupStatus::class)],
            'start_at'      => ['nullable', 'date'],
            'end_at'        => ['nullable', 'date', 'after_or_equal:start_at'],
        ];
    }

    public function messages(): array
    {
        return [
            'round_id.exists'       => 'The selected round is invalid.',
            'display_order.in'      => 'Please provide a valid display order.',
            'status.in'             => 'Please provide a valid status.',
            'end_at.after_or_equal' => 'End date & time must be on or after the start date & time.',
        ];
    }
}
