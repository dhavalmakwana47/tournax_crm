<?php

declare(strict_types=1);

namespace App\Http\Requests\Tournament;

use App\Enums\PlayerRole;
use App\Enums\RoleEnum;
use App\Models\Player;
use App\Models\User;
use App\Repositories\Contracts\TeamRepositoryInterface;
use Closure;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateWebPlayerRequest extends FormRequest
{
    private ?Player $resolvedPlayer = null;

    public function authorize(): bool
    {
        $playerId = $this->input('player_id');

        if (! $playerId) {
            return false;
        }

        $this->resolvedPlayer = Player::with('team.tournamentTeams.tournament')->find($playerId);

        if (! $this->resolvedPlayer || ! $this->resolvedPlayer->team) {
            return false;
        }

        return $this->resolvedPlayer->team->tournamentTeams->contains(
            fn ($tt) => (int) $tt->tournament?->created_by === (int) $this->user()->id
        );
    }

    public function rules(): array
    {
        $player = $this->resolvedPlayer
            ?? ($this->input('player_id')
                ? app(TeamRepositoryInterface::class)->findPlayer((int) $this->input('player_id'))
                : null);

        $tournament = $player?->team?->tournamentTeams?->first()?->tournament;
        $teamRepository = app(TeamRepositoryInterface::class);

        return [
            'player_id' => ['required', 'integer', 'exists:players,id'],
            'user_id'   => [
                'sometimes',
                'nullable',
                'integer',
                'exists:users,id',
                function (string $attribute, mixed $value, Closure $fail) use ($player, $tournament, $teamRepository): void {
                    if ($value === null || $value === '') {
                        return;
                    }

                    $user = User::find((int) $value);
                    if ($user && ! $user->hasRole(RoleEnum::Player->value)) {
                        $fail('Selected user does not have the Player role.');

                        return;
                    }

                    if ($tournament && $teamRepository->isUserRegisteredInTournament((int) $value, $tournament->id, $player?->id)) {
                        $fail('This registered player is already added to a squad in this tournament.');
                    }
                },
            ],
            'name'      => ['sometimes', 'string', 'max:20'],
            'game_uid'  => [
                'nullable',
                'string',
                'regex:/^\d{2,18}$/',
                function (string $attribute, mixed $value, Closure $fail) use ($player, $tournament): void {
                    if ($value === null || $value === '') {
                        return;
                    }
                    $exists = \App\Models\Player::whereNotNull('game_uid')
                        ->whereRaw('LOWER(game_uid) = ?', [strtolower(trim($value))])
                        ->where('id', '!=', $player?->id ?? 0)
                        ->whereHas('team.tournamentTeams', fn ($q) => $q->where('tournament_id', $tournament->id))
                        ->exists();
                    if ($exists) {
                        $fail('This Game UID is already registered in this tournament.');
                    }
                },
            ],
            'role'      => ['nullable', Rule::enum(PlayerRole::class)],
            'country'   => ['nullable', 'string', 'max:3'],
        ];
    }

    public function messages(): array
    {
        return [
            'name.max'       => 'Player IGN must not exceed 20 characters.',
            'game_uid.regex' => 'Game UID must contain only 2 to 18 digits (numbers only).',
        ];
    }
}
