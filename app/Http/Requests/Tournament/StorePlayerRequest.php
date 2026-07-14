<?php

declare(strict_types=1);

namespace App\Http\Requests\Tournament;

use App\Enums\PlayerRole;
use App\Repositories\Contracts\TeamRepositoryInterface;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rules\Enum;

class StorePlayerRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        $team       = $this->route('team');
        $tournament = $this->route('tournament');
        $maxPlayers = $tournament?->max_players_per_team ?? 0;
        $repository = app(TeamRepositoryInterface::class);

        return [
            'name'     => [
                'required',
                'string',
                'max:100',
                function (string $attribute, mixed $value, \Closure $fail) use ($team, $maxPlayers, $repository): void {
                    if ($team && $repository->playerCount($team->id) >= $maxPlayers) {
                        $fail("Team already has the maximum {$maxPlayers} players allowed.");
                    }
                },
            ],
            'game_uid' => ['nullable', 'string', 'max:50'],
            'role'     => ['nullable', new Enum(PlayerRole::class)],
            'country'  => ['nullable', 'string', 'size:3'],
            'user_id'  => ['nullable', 'integer', 'exists:users,id'],
        ];
    }
}
