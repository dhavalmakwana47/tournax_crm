<?php

declare(strict_types=1);

namespace App\Http\Requests\Tournament;

use App\Models\GameMatch;
use Illuminate\Foundation\Http\FormRequest;

class ImportMatchGroupTeamsRequest extends FormRequest
{
    public function authorize(): bool
    {
        $matchId = $this->input('match_id');

        if (! $matchId) {
            return false;
        }

        $match = GameMatch::with('group.round.stage.tournament')->find($matchId);

        return $match !== null && (int) $match->group?->round?->stage?->tournament?->created_by === (int) $this->user()->id;
    }

    public function rules(): array
    {
        return [
            'match_id' => ['required', 'integer', 'exists:matches,id'],
            'shuffle'  => ['sometimes', 'boolean'],
        ];
    }
}

