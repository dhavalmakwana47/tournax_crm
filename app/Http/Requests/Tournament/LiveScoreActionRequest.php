<?php

declare(strict_types=1);

namespace App\Http\Requests\Tournament;

use App\Repositories\Contracts\LiveMatchScoreRepositoryInterface;
use Illuminate\Foundation\Http\FormRequest;

class LiveScoreActionRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        $maxPlayers = $this->resolveMaxPlayers();

        return [
            'team_id'         => ['required', 'integer', 'min:1'],
            'action'          => ['required', 'string', 'in:kill_plus,kill_minus,alive_minus,alive_plus,knock_plus,knock_minus,wipe,revive,set_values'],
            'kills'           => ['nullable', 'integer', 'min:0', 'max:99'],
            'alive_players'   => ['nullable', 'integer', 'min:0', "max:{$maxPlayers}"],
            'knocked_players' => ['nullable', 'integer', 'min:0', "max:{$maxPlayers}"],
            'is_eliminated'   => ['nullable', 'boolean'],
            'eliminated_rank' => ['nullable', 'integer', 'min:1', 'max:64'],
            'bonus_points'     => ['nullable', 'integer', 'min:-100', 'max:100'],
            'penalty_points'   => ['nullable', 'integer', 'min:0', 'max:100'],
            'expected_version' => ['nullable', 'integer', 'min:0'],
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

    private function resolveMaxPlayers(): int
    {
        $matchId = $this->route('match');

        if (! $matchId) {
            return 4;
        }

        $match = app(LiveMatchScoreRepositoryInterface::class)->findMatchWithContext((int) $matchId);

        $mode = $match->isScrimMatch()
            ? $match->scrimSession?->series?->mode
            : $match->group?->round?->stage?->tournament?->mode;

        return self::maxPlayersFromMode($mode);
    }

    private static function maxPlayersFromMode(mixed $mode): int
    {
        return match ((string) ($mode instanceof \BackedEnum ? $mode->value : $mode)) {
            'solo' => 1,
            'duo'  => 2,
            default => 4,
        };
    }
}
