<?php

declare(strict_types=1);

namespace App\Http\Requests\Tournament;

use App\Enums\PlayerRole;
use App\Enums\RoleEnum;
use App\Models\Player;
use App\Models\User;
use App\Repositories\Contracts\TeamRepositoryInterface;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Http\Exceptions\HttpResponseException;
use Illuminate\Contracts\Validation\Validator;
use Illuminate\Support\Facades\Log;
use Illuminate\Validation\Rules\Enum;

class StorePlayerRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    protected function failedValidation(Validator $validator): never
    {
        throw new HttpResponseException(response()->json([
            'success' => false,
            'message' => 'Validation failed.',
            'errors'  => $validator->errors(),
        ], 422));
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
                'max:20',
                function (string $attribute, mixed $value, \Closure $fail) use ($team, $maxPlayers, $repository): void {
                    if ($team && $repository->playerCount($team->id) >= $maxPlayers) {
                        $fail("Team already has the maximum {$maxPlayers} players allowed.");
                    }
                },
            ],
            'game_uid' => [
                'nullable',
                'string',
                'regex:/^\d{2,18}$/',
                function (string $attribute, mixed $value, \Closure $fail) use ($tournament): void {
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
            'country'  => ['nullable', 'string', 'size:3'],
            'user_id'  => [
                'nullable',
                'integer',
                'exists:users,id',
                function (string $attribute, mixed $value, \Closure $fail) use ($tournament): void {
                    $user = User::find($value);

                    if ($user && ! $user->hasRole(RoleEnum::Player->value)) {
                        $fail('The selected user does not have the Player role.');
                        return;
                    }

                    $exists = Player::whereNotNull('user_id')
                        ->where('user_id', $value)
                        ->whereHas('team.tournamentTeams', fn($q) => $q->where('tournament_id', $tournament->id))
                        ->exists();

                    if ($exists) {
                        $fail('This user is already registered as a player in this tournament.');
                    }
                },
            ],
            'role'     => ['nullable', new Enum(PlayerRole::class)],
        ];
    }
}
