<?php

declare(strict_types=1);

namespace App\Http\Requests\Tournament;

use App\Enums\PlayerRole;
use App\Enums\RoleEnum;
use App\Models\Tournament;
use App\Models\User;
use App\Repositories\Contracts\TeamRepositoryInterface;
use App\Repositories\Contracts\TournamentRepositoryInterface;
use Closure;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreWebPlayerRequest extends FormRequest
{
    private ?Tournament $resolvedTournament = null;

    public function authorize(): bool
    {
        $tournamentId = $this->input('tournament_id');

        if (! $tournamentId) {
            return false;
        }

        $this->resolvedTournament = Tournament::find($tournamentId);

        return $this->resolvedTournament !== null
            && (int) $this->resolvedTournament->created_by === (int) $this->user()->id;
    }

    public function rules(): array
    {
        $tournament = $this->resolvedTournament
            ?? ($this->input('tournament_id')
                ? app(TournamentRepositoryInterface::class)->findById((int) $this->input('tournament_id'))
                : null);

        $teamId = $this->input('team_id') ? (int) $this->input('team_id') : null;
        $maxPlayers = $tournament?->max_players_per_team ?? 0;
        $teamRepository = app(TeamRepositoryInterface::class);

        return [
            'tournament_id' => ['required', 'integer', 'exists:tournaments,id'],
            'team_id'       => ['required', 'integer', 'exists:teams,id'],
            'user_id'       => [
                'nullable',
                'integer',
                'exists:users,id',
                function (string $attribute, mixed $value, Closure $fail) use ($tournament, $teamRepository): void {
                    $user = User::find((int) $value);

                    if ($user && ! $user->hasRole(RoleEnum::Player->value)) {
                        $fail('Selected user does not have the Player role.');

                        return;
                    }

                    if ($tournament && $teamRepository->isUserRegisteredInTournament((int) $value, $tournament->id)) {
                        $fail('This registered player is already added to a squad in this tournament.');
                    }
                },
            ],
            'name'          => [
                'required',
                'string',
                'max:20',
                function (string $attribute, mixed $value, Closure $fail) use ($teamId, $maxPlayers, $teamRepository): void {
                    if ($teamId && $maxPlayers > 0 && $teamRepository->playerCount($teamId) >= $maxPlayers) {
                        $fail("Squad already has the maximum {$maxPlayers} players allowed.");
                    }
                },
            ],
            'game_uid'      => [
                'nullable',
                'string',
                'regex:/^\d{2,18}$/',
                function (string $attribute, mixed $value, Closure $fail) use ($tournament): void {
                    if ($value === null || $value === '') {
                        return;
                    }
                    $exists = \App\Models\Player::whereNotNull('game_uid')
                        ->whereRaw('LOWER(game_uid) = ?', [strtolower(trim($value))])
                        ->whereHas('team.tournamentTeams', fn ($q) => $q->where('tournament_id', $tournament->id))
                        ->exists();
                    if ($exists) {
                        $fail('This Game UID is already registered in this tournament.');
                    }
                },
            ],
            'role'          => ['nullable', Rule::enum(PlayerRole::class)],
            'country'       => ['nullable', 'string', 'max:3'],
        ];
    }

    public function messages(): array
    {
        return [
            'user_id.exists' => 'Selected registered player was not found.',
            'name.required'  => 'Please enter the player in-game name (IGN).',
            'name.max'       => 'Player IGN must not exceed 20 characters.',
            'game_uid.regex' => 'Game UID must contain only 2 to 18 digits (numbers only).',
        ];
    }
}
