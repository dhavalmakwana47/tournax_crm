<?php

declare(strict_types=1);

namespace App\Http\Requests\Tournament;

use App\Models\Player;
use Illuminate\Foundation\Http\FormRequest;

class DeleteWebPlayerRequest extends FormRequest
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
            'tournament_id' => ['required', 'integer', 'exists:tournaments,id'],
        ];
    }
}
