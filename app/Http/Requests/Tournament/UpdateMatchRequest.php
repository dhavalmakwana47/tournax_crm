<?php

declare(strict_types=1);

namespace App\Http\Requests\Tournament;

use App\Models\GameMatch;
use App\Enums\MatchStatus;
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

        $match = GameMatch::with('group.round.stage.tournament')->find($matchId);
        $this->match = $match;

        return $match !== null && $match->group->round->stage->tournament->created_by === $this->user()->id;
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
        return [
            'match_id'     => ['required', 'integer', 'exists:matches,id'],
            'match_number' => [
                'required',
                'integer',
                'min:1',
                'max:99',
                Rule::unique('matches', 'match_number')->where('group_id', $this->match->group_id)->ignore($this->match->id),
            ],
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
