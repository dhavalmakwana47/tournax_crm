<?php

declare(strict_types=1);

namespace App\Http\Requests\Tournament;

use App\Enums\MatchTeamStatus;
use App\Models\GameMatch;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateMatchSlotsRequest extends FormRequest
{
    public function authorize(): bool
    {
        $matchId = $this->input('match_id');

        if (! $matchId) {
            return false;
        }

        $match = GameMatch::with('group.round.stage.tournament')->find($matchId);

        return $match !== null && $match->group->round->stage->tournament->created_by === $this->user()->id;
    }

    public function rules(): array
    {
        return [
            'match_id'        => ['required', 'integer', 'exists:matches,id'],
            'slots'           => ['required', 'array', 'min:1'],
            'slots.*.team_id' => ['required', 'integer', 'exists:teams,id'],
            'slots.*.slot'    => ['required', 'integer', 'min:1', 'max:100', 'distinct'],
            'slots.*.lane'    => ['sometimes', 'nullable', 'string', 'max:255'],
            'slots.*.status'  => ['sometimes', Rule::enum(MatchTeamStatus::class)],
        ];
    }

    public function messages(): array
    {
        return [
            'slots.*.slot.distinct' => 'Each squad must have a unique slot number.',
        ];
    }
}
