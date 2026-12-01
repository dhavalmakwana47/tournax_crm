<?php

declare(strict_types=1);

namespace App\Http\Requests\Tournament;

use Illuminate\Foundation\Http\FormRequest;

class LiveScoreActionRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'team_id'         => ['required', 'integer', 'min:1'],
            'action'          => ['required', 'string', 'in:kill_plus,kill_minus,alive_minus,alive_plus,knock_plus,knock_minus,wipe,revive,set_values'],
            'kills'           => ['nullable', 'integer', 'min:0', 'max:99'],
            'alive_players'   => ['nullable', 'integer', 'min:0', 'max:4'],
            'knocked_players' => ['nullable', 'integer', 'min:0', 'max:4'],
            'is_eliminated'   => ['nullable', 'boolean'],
            'eliminated_rank' => ['nullable', 'integer', 'min:1', 'max:64'],
            'bonus_points'    => ['nullable', 'integer', 'min:-100', 'max:100'],
            'penalty_points'  => ['nullable', 'integer', 'min:0', 'max:100'],
        ];
    }

    public function messages(): array
    {
        return [
            'action.in' => 'Unsupported live scoring action.',
        ];
    }

    public function attributes(): array
    {
        return [
            'team_id'         => 'team',
            'alive_players'   => 'alive players',
            'knocked_players' => 'knocked players',
        ];
    }
}
