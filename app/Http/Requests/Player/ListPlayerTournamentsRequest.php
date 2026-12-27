<?php

declare(strict_types=1);

namespace App\Http\Requests\Player;

use App\Enums\TournamentStatus;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class ListPlayerTournamentsRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'per_page'          => ['sometimes', 'integer', 'min:1', 'max:100'],
            'status'            => ['sometimes', 'nullable', Rule::enum(TournamentStatus::class)],
            'search'            => ['sometimes', 'nullable', 'string', 'max:100'],
            'game_id'           => ['sometimes', 'nullable', 'integer', 'min:1'],
            'registration_open' => ['sometimes', 'nullable', 'boolean'],
            'participated_only' => ['sometimes', 'nullable', 'boolean'],
        ];
    }
}
