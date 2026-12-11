<?php

declare(strict_types=1);

namespace App\Http\Requests\Tournament;

use App\Enums\TournamentCopilotTone;
use Illuminate\Foundation\Http\FormRequest;

class GenerateTournamentSetupRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'prompt' => ['required', 'string', 'min:10', 'max:8000'],
            'game_id' => ['nullable', 'integer', 'exists:games,id'],
            'start_date' => ['nullable', 'date'],
            'tone' => ['nullable', 'string', 'in:'.implode(',', array_column(TournamentCopilotTone::cases(), 'value'))],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'prompt.required' => 'Describe the tournament you want to set up.',
            'prompt.min' => 'Add a bit more detail (at least 10 characters) so the copilot can build a setup.',
            'prompt.max' => 'Keep the description under 8000 characters.',
            'tone.in' => 'Choose a tone of competitive, casual, community, or corporate.',
            'game_id.exists' => 'Select an active game.',
            'start_date.date' => 'Anchor start date must be a valid date.',
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'prompt' => 'tournament description',
            'game_id' => 'game',
            'start_date' => 'anchor start date',
            'tone' => 'tone',
        ];
    }
}
