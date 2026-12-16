<?php

declare(strict_types=1);

namespace App\Http\Requests\Tournament;

use App\Models\GameMatch;
use App\Support\OrganizerMatchAuthorization;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class AddMatchTeamRequest extends FormRequest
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

        return $match !== null && OrganizerMatchAuthorization::owns($match, $this->user());
    }

    public function rules(): array
    {
        return [
            'match_id' => ['required', 'integer', 'exists:matches,id'],
            'team_id'  => ['required', 'integer', 'exists:teams,id'],
            'slot'     => ['required', 'integer', 'min:1', 'max:100', Rule::unique('match_team', 'slot')->where(function ($query) {
                return $query->where('match_id', $this->input('match_id'));
            })],
            'lane'     => ['sometimes', 'nullable', 'string', 'max:255'],
        ];
    }

    public function messages(): array
    {
        return [
            'slot.unique' => 'Slot already exists for this match.',
        ];
    }
}
