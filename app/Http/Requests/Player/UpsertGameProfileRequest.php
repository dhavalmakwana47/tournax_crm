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
            'in_game_name'   => ['required', 'string', 'min:1', 'max:100'],
            'game_uid'       => ['required', 'string', 'min:2', 'max:64'],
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
            'game_uid.required'     => 'Enter your Game UID / Riot ID for this game.',
        ];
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

