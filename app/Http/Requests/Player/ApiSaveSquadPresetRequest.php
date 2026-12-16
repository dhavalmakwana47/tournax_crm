<?php

declare(strict_types=1);

namespace App\Http\Requests\Player;

use App\Enums\PlayerRole;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class ApiSaveSquadPresetRequest extends FormRequest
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
            'name' => ['required', 'string', 'min:2', 'max:40'],
            'short_name' => ['nullable', 'string', 'max:6'],
            'country' => ['nullable', 'string', 'max:3'],
            'captain_name' => ['nullable', 'string', 'max:20'],
            'captain_email' => ['nullable', 'string', 'email:rfc', 'max:100'],
            'captain_phone' => ['nullable', 'string', 'regex:/^\d{1,20}$/'],
            'game_id' => ['nullable', 'integer', 'min:1'],
            'is_default' => ['nullable', 'boolean'],
            'players' => ['required', 'array', 'min:1', 'max:8'],
            'players.*.user_id' => ['nullable', 'integer', 'min:1'],
            'players.*.name' => ['required', 'string', 'min:1', 'max:20'],
            'players.*.game_uid' => ['required', 'string', 'regex:/^\d{2,18}$/'],
            'players.*.role' => ['required', Rule::enum(PlayerRole::class)],
            'players.*.country' => ['nullable', 'string', 'max:3'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'name.required' => 'Please enter a squad or preset name.',
            'players.required' => 'Add at least one player to save this squad preset.',
            'players.*.name.required' => 'Every player requires an in-game name (IGN).',
            'players.*.game_uid.required' => 'Every player requires a valid numeric Game UID.',
            'players.*.game_uid.regex' => 'Player Game UID must contain only 2 to 18 digits (numbers only).',
            'players.*.role.required' => 'Please choose a role for every player.',
        ];
    }
}
