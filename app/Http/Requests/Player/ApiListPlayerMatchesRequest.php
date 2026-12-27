<?php

declare(strict_types=1);

namespace App\Http\Requests\Player;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class ApiListPlayerMatchesRequest extends FormRequest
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
            'status'   => ['nullable', 'string', Rule::in(['all', 'live', 'upcoming', 'completed'])],
            'type'     => ['nullable', 'string', Rule::in(['all', 'tournament', 'scrim'])],
            'action'   => ['nullable', 'string', Rule::in(['all', 'check_in', 'room_ready', 'proof', 'dispute'])],
            'game_id'       => ['nullable', 'integer', 'min:1'],
            'tournament_id' => ['nullable', 'integer', 'min:1'],
            'q'             => ['nullable', 'string', 'max:120'],
            'match_id' => ['nullable', 'integer', 'min:1'],
            'page'     => ['nullable', 'integer', 'min:1'],
        ];
    }
}
