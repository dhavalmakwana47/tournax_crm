<?php

declare(strict_types=1);

namespace App\Http\Requests\Tournament;

use App\Enums\PlayerRole;
use App\Models\Player;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateWebPlayerRequest extends FormRequest
{
    public function authorize(): bool
    {
        $playerId = $this->input('player_id');

        if (! $playerId) {
            return false;
        }

        $player = Player::with('team.tournamentTeams.tournament')->find($playerId);

        if (! $player || ! $player->team) {
            return false;
        }

        return $player->team->tournamentTeams->contains(
            fn ($tt) => (int) $tt->tournament?->created_by === (int) $this->user()->id
        );
    }

    public function rules(): array
    {
        return [
            'player_id' => ['required', 'integer', 'exists:players,id'],
            'name' => ['sometimes', 'string', 'max:100'],
            'game_uid' => ['nullable', 'string', 'max:50'],
            'role' => ['nullable', Rule::enum(PlayerRole::class)],
            'country' => ['nullable', 'string', 'max:3'],
        ];
    }
}
