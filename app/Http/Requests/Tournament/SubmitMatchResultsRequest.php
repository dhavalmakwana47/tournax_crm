<?php

declare(strict_types=1);

namespace App\Http\Requests\Tournament;

use App\Models\GameMatch;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Contracts\Validation\Validator;

class SubmitMatchResultsRequest extends FormRequest
{
    public function authorize(): bool
    {
        $matchId = $this->input('match_id');

        if (! $matchId) {
            return false;
        }

        $match = GameMatch::with([
            'group.round.stage.tournament',
            'scrimSession.series',
        ])->find($matchId);

        if ($match === null || $this->user() === null) {
            return false;
        }

        if ($match->isScrimMatch()) {
            return (int) ($match->scrimSession?->series?->created_by) === (int) $this->user()->id;
        }

        return $match->group?->round?->stage?->tournament !== null
            && (int) $match->group->round->stage->tournament->created_by === (int) $this->user()->id;
    }

    public function rules(): array
    {
        return [
            'match_id'                         => ['required', 'integer', 'exists:matches,id'],
            'results'                          => ['required', 'array', 'min:1'],
            'results.*.team_id'                => ['required', 'integer', 'exists:teams,id'],
            'results.*.rank'                   => ['required', 'integer', 'min:1', 'max:100'],
            'results.*.kills'                  => ['sometimes', 'integer', 'min:0'],
            'results.*.bonus_points'           => ['sometimes', 'integer', 'min:0'],
            'results.*.penalty_points'         => ['sometimes', 'integer', 'min:0'],
            'results.*.survival_time'          => ['sometimes', 'integer', 'min:0'],
            'results.*.players'                => ['sometimes', 'array'],
            'results.*.players.*.player_id'    => ['required', 'integer', 'exists:players,id'],
            'results.*.players.*.kills'        => ['sometimes', 'integer', 'min:0'],
            'results.*.players.*.assists'      => ['sometimes', 'integer', 'min:0'],
            'results.*.players.*.damage'       => ['sometimes', 'integer', 'min:0'],
            'results.*.players.*.headshots'    => ['sometimes', 'integer', 'min:0'],
            'results.*.players.*.revives'      => ['sometimes', 'integer', 'min:0'],
            'results.*.players.*.healing'      => ['sometimes', 'integer', 'min:0'],
            'results.*.players.*.survival_time' => ['sometimes', 'integer', 'min:0'],
            'results.*.players.*.finishes'     => ['sometimes', 'integer', 'min:0'],
        ];
    }

    public function withValidator(Validator $validator): void
    {
        $validator->after(function (Validator $v): void {
            $results = $this->input('results', []);

            if (! is_array($results)) {
                return;
            }

            $ranks   = array_column($results, 'rank');
            $teamIds = array_column($results, 'team_id');

            if (count($ranks) !== count(array_unique($ranks))) {
                $v->errors()->add('results', 'Each team must have a unique rank within the same match.');
            }

            if (count($teamIds) !== count(array_unique($teamIds))) {
                $v->errors()->add('results', 'Duplicate team entries are not allowed in the same submission.');
            }

            foreach ($results as $index => $teamResult) {
                if (! is_array($teamResult)) {
                    continue;
                }

                $players = $teamResult['players'] ?? [];
                if (! is_array($players) || $players === []) {
                    continue;
                }

                $playerIds = array_column($players, 'player_id');
                if (count($playerIds) !== count(array_unique($playerIds))) {
                    $v->errors()->add(
                        "results.{$index}.players",
                        'Duplicate player entries are not allowed for the same squad.'
                    );
                }

                $teamKills = max(0, (int) ($teamResult['kills'] ?? 0));
                $playerKills = array_sum(array_map(
                    static fn ($player): int => is_array($player) ? max(0, (int) ($player['kills'] ?? 0)) : 0,
                    $players
                ));

                if ($playerKills > $teamKills) {
                    $v->errors()->add(
                        "results.{$index}.kills",
                        "Total player kills ({$playerKills}) cannot exceed squad kills ({$teamKills})."
                    );
                }
            }
        });
    }
}
