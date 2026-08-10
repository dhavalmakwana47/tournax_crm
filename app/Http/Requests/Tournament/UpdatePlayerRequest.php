<?php

declare(strict_types=1);

namespace App\Http\Requests\Tournament;

use App\Enums\PlayerRole;
use App\Enums\PlayerStatus;
use App\Enums\RoleEnum;
use App\Models\Player;
use App\Models\User;
use Illuminate\Contracts\Validation\Validator;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Http\Exceptions\HttpResponseException;
use Illuminate\Support\Facades\Log;
use Illuminate\Validation\Rules\Enum;

class UpdatePlayerRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    protected function failedValidation(Validator $validator): never
    {
    Log::info('Validation failed for UpdatePlayerRequest', [
        'errors' => $validator->errors(),
    ]);
        throw new HttpResponseException(response()->json([
            'success' => false,
            'message' => 'Validation failed.',
            'errors'  => $validator->errors(),
        ], 422));
    }

    public function rules(): array
    {
        $tournament = $this->route('tournament');
        $player     = $this->route('player');

        return [
            'name'     => ['sometimes', 'string', 'max:100'],
            'game_uid' => ['sometimes', 'nullable', 'string', 'max:50'],
            'role'     => ['sometimes', 'nullable', new Enum(PlayerRole::class)],
            'country'  => ['sometimes', 'nullable', 'string', 'size:3'],
            'status'   => ['sometimes', new Enum(PlayerStatus::class)],
            'user_id'  => [
                'sometimes',
                'nullable',
                'integer',
                'exists:users,id',
                function (string $attribute, mixed $value, \Closure $fail) use ($tournament, $player): void {
                    $user = User::find($value);

                    if ($user && ! $user->hasRole(RoleEnum::Player->value)) {
                        $fail('The selected user does not have the Player role.');
                        return;
                    }

                    $exists = Player::whereNotNull('user_id')
                        ->where('user_id', $value)
                        ->where('id', '!=', $player?->id)
                        ->whereHas('team.tournamentTeams', fn ($q) => $q->where('tournament_id', $tournament->id))
                        ->exists();

                    if ($exists) {
                        $fail('This user is already registered as a player in this tournament.');
                    }
                },
            ],
        ];
    }
}
