<?php

declare(strict_types=1);

namespace App\Http\Requests\Tournament;

use App\Enums\MatchStatus;
use App\Models\GameMatch;
use App\Support\OrganizerMatchAuthorization;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateMatchRequest extends FormRequest
{
    protected $match;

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
        $this->match = $match;

        return $match !== null && OrganizerMatchAuthorization::owns($match, $this->user());
    }

    protected function prepareForValidation(): void
    {
        $normalized = [];

        foreach (['name', 'map', 'room_id', 'room_password', 'scheduled_at', 'started_at', 'ended_at'] as $field) {
            if ($this->has($field) && $this->input($field) === '') {
                $normalized[$field] = null;
            }
        }

        if ($normalized !== []) {
            $this->merge($normalized);
        }
    }

    public function rules(): array
    {
        $unique = Rule::unique('matches', 'match_number')->ignore($this->match?->id);

        if ($this->match?->isScrimMatch()) {
            $unique->where('scrim_session_id', $this->match->scrim_session_id);
        } else {
            $unique->where('group_id', $this->match?->group_id);
        }

        return [
            'match_id'     => ['required', 'integer', 'exists:matches,id'],
            'match_number' => ['required', 'integer', 'min:1', 'max:99', $unique],
            'name'          => ['sometimes', 'nullable', 'string', 'max:255'],
            'map'           => ['sometimes', 'nullable', 'string', 'max:255'],
            'room_id'       => ['sometimes', 'nullable', 'string', 'max:64'],
            'room_password' => ['sometimes', 'nullable', 'string', 'max:64'],
            'publish_room'  => ['sometimes', 'boolean'],
            'scheduled_at'  => ['sometimes', 'nullable', 'date'],
            'started_at'   => ['sometimes', 'nullable', 'date'],
            'ended_at'     => ['sometimes', 'nullable', 'date'],
            'status'       => ['sometimes', Rule::enum(MatchStatus::class)],
        ];
    }
}
