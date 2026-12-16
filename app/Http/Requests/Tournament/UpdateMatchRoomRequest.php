<?php

declare(strict_types=1);

namespace App\Http\Requests\Tournament;

use App\Models\GameMatch;
use App\Support\OrganizerMatchAuthorization;
use Illuminate\Foundation\Http\FormRequest;

class UpdateMatchRoomRequest extends FormRequest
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

    protected function prepareForValidation(): void
    {
        $normalized = [];

        foreach (['room_id', 'room_password'] as $field) {
            if ($this->has($field)) {
                $trimmed = trim((string) $this->input($field));
                $normalized[$field] = $trimmed !== '' ? $trimmed : null;
            }
        }

        if ($normalized !== []) {
            $this->merge($normalized);
        }
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'match_id'      => ['required', 'integer', 'exists:matches,id'],
            'room_id'       => ['nullable', 'string', 'max:64'],
            'room_password' => ['nullable', 'string', 'max:64'],
            'publish_room'  => ['required', 'boolean'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'room_id.max'       => 'Room ID may not exceed 64 characters.',
            'room_password.max' => 'Room Password may not exceed 64 characters.',
        ];
    }
}

