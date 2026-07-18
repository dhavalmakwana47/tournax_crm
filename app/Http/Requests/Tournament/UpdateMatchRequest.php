<?php

declare(strict_types=1);

namespace App\Http\Requests\Tournament;

use App\Models\GameMatch;
use App\Enums\MatchStatus;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateMatchRequest extends FormRequest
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
            'match_id'     => ['required', 'integer', 'exists:matches,id'],
            'match_number' => ['sometimes', 'integer', 'min:1'],
            'name'         => ['sometimes', 'nullable', 'string', 'max:255'],
            'map'          => ['sometimes', 'nullable', 'string', 'max:255'],
            'scheduled_at' => ['sometimes', 'nullable', 'date'],
            'started_at'   => ['sometimes', 'nullable', 'date'],
            'ended_at'     => ['sometimes', 'nullable', 'date'],
            'status'       => ['sometimes', Rule::enum(MatchStatus::class)],
        ];
    }
}
