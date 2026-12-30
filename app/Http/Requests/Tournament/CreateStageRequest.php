<?php

declare(strict_types=1);

namespace App\Http\Requests\Tournament;

use App\Enums\StageStatus;
use App\Enums\StageType;
use App\Models\Tournament;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class CreateStageRequest extends FormRequest
{
    public function authorize(): bool
    {
        $tournamentId = $this->input('tournament_id');

        if (! $tournamentId) {
            return false;
        }

        $tournament = Tournament::find($tournamentId);

        return $tournament !== null && $tournament->created_by === $this->user()->id;
    }

    public function rules(): array
    {
        return [
            'tournament_id' => ['required', 'integer', 'exists:tournaments,id'],
            'name'          => ['required', 'string', 'max:50'],
            'description'   => ['nullable', 'string', 'max:1000'],
            'stage_type'    => ['required', Rule::enum(StageType::class)],
            'order'         => ['sometimes', 'integer', 'min:1', 'max:99'],
            'status'        => ['sometimes', Rule::enum(StageStatus::class)],
            'start_at'      => ['nullable', 'date'],
            'end_at'        => ['nullable', 'date', 'after_or_equal:start_at'],
        ];
    }

    public function messages(): array
    {
        return [
            'stage_type.in'         => 'Please provide a valid stage type.',
            'end_at.after_or_equal' => 'End date & time must be on or after the start date & time.',
        ];
    }
}
