<?php

declare(strict_types=1);

namespace App\Http\Requests\Player;

use App\Enums\PlayerRole;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpsertGameProfileRequest extends FormRequest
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
            'game_id'        => ['required', 'integer', 'exists:games,id'],
            'in_game_name'   => ['required', 'string', 'min:1', 'max:20'],
            'game_uid'       => ['required', 'string', 'regex:/^\d{2,18}$/'],
            'preferred_role' => ['nullable', Rule::enum(PlayerRole::class)],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'game_id.required'      => 'Please select a game.',
            'in_game_name.required' => 'Enter your primary In-Game Name (IGN) for this game.',
            'in_game_name.max'      => 'In-Game Name (IGN) must not exceed 20 characters.',
            'game_uid.required'     => 'Enter your numeric Game UID for this game.',
            'game_uid.regex'        => 'Game UID must contain only 2 to 18 digits (numbers only).',
        ];
    }

    protected function prepareForValidation(): void
    {
        $this->merge([
            'in_game_name' => trim((string) $this->input('in_game_name', '')),
            'game_uid'     => trim((string) $this->input('game_uid', '')),
        ]);
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'game_id'        => 'game',
            'in_game_name'   => 'in-game name',
            'game_uid'       => 'game UID',
            'preferred_role' => 'preferred role',
        ];
    }
}

