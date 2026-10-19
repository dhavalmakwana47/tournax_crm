<?php

declare(strict_types=1);

namespace App\Http\Requests\Tournament;

use App\Enums\PlayerRole;
use App\Models\Tournament;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreWebPlayerRequest extends FormRequest
{
    public function authorize(): bool
    {
        $tournamentId = $this->input('tournament_id');

        if (! $tournamentId) {
            return false;
        }

        $tournament = Tournament::find($tournamentId);

        return $tournament !== null && (int) $tournament->created_by === (int) $this->user()->id;
    }

    public function rules(): array
    {
        return [
            'tournament_id' => ['required', 'integer', 'exists:tournaments,id'],
            'team_id' => ['required', 'integer', 'exists:teams,id'],
            'name' => ['required', 'string', 'max:100'],
            'game_uid' => ['nullable', 'string', 'max:50'],
            'role' => ['nullable', Rule::enum(PlayerRole::class)],
            'country' => ['nullable', 'string', 'max:3'],
        ];
    }
}
