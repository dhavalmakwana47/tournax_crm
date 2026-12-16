<?php

declare(strict_types=1);

namespace App\Http\Requests\Tournament;

use App\Models\GameMatch;
use Illuminate\Foundation\Http\FormRequest;

class DeleteMatchResultsRequest extends FormRequest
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
            'match_id' => ['required', 'integer', 'exists:matches,id'],
        ];
    }
}
