<?php

declare(strict_types=1);

namespace App\Http\Requests\Player;

use App\Enums\PlayerRole;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class SaveSquadPresetRequest extends FormRequest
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
            'name'               => ['required', 'string', 'min:2', 'max:100'],
            'short_name'         => ['nullable', 'string', 'max:10'],
            'country'            => ['nullable', 'string', 'max:3'],
            'captain_name'       => ['nullable', 'string', 'max:100'],
            'captain_email'      => ['nullable', 'string', 'email:rfc', 'max:150'],
            'captain_phone'      => ['nullable', 'string', 'max:40'],
            'game_id'            => ['nullable', 'integer', 'exists:games,id'],
            'is_default'         => ['nullable', 'boolean'],
            'players'            => ['required', 'array', 'min:1', 'max:8'],
            'players.*.name'     => ['required', 'string', 'min:1', 'max:100'],
            'players.*.game_uid' => ['required', 'string', 'min:2', 'max:50'],
            'players.*.role'     => ['required', Rule::enum(PlayerRole::class)],
            'players.*.country'  => ['nullable', 'string', 'max:3'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'name.required'               => 'Please enter a squad or preset name.',
            'players.required'            => 'Add at least one player to save this squad preset.',
            'players.max'                 => 'A saved preset can hold up to 8 players.',
            'players.*.name.required'     => 'Every player requires an in-game name (IGN).',
            'players.*.game_uid.required' => 'Every player requires a valid Character / Game UID.',
            'players.*.role.required'     => 'Please choose a role for every player.',
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'name'               => 'squad name',
            'short_name'         => 'short tag',
            'captain_email'      => 'captain email',
            'players.*.name'     => 'player IGN',
            'players.*.game_uid' => 'player Game UID',
            'players.*.role'     => 'player role',
        ];
    }
}

