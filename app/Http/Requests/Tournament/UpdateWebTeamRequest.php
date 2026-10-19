<?php

declare(strict_types=1);

namespace App\Http\Requests\Tournament;

use App\Models\Team;
use Illuminate\Foundation\Http\FormRequest;

class UpdateWebTeamRequest extends FormRequest
{
    public function authorize(): bool
    {
        $teamId = $this->input('team_id');

        if (! $teamId) {
            return false;
        }

        $team = Team::with('tournamentTeams.tournament')->find($teamId);

        if (! $team) {
            return false;
        }

        return $team->tournamentTeams->contains(
            fn ($tt) => (int) $tt->tournament?->created_by === (int) $this->user()->id
        );
    }

    public function rules(): array
    {
        return [
            'team_id' => ['required', 'integer', 'exists:teams,id'],
            'name' => ['sometimes', 'string', 'max:100'],
            'short_name' => ['nullable', 'string', 'max:10'],
            'country' => ['nullable', 'string', 'max:3'],
        ];
    }
}
