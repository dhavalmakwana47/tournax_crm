<?php

declare(strict_types=1);

namespace App\Http\Requests\Tournament;

use App\Models\Tournament;
use Illuminate\Foundation\Http\FormRequest;

class StoreWebTeamRequest extends FormRequest
{
    public function authorize(): bool
    {
        $tournamentId = $this->input('tournament_id');

        if (! $tournamentId) {
            return false;
        }

        $tournament = Tournament::find($tournamentId);

        return $tournament !== null && (int) $tournament->created_by === (int) $this->user()->id;
    }

    public function rules(): array
    {
        return [
            'tournament_id' => ['required', 'integer', 'exists:tournaments,id'],
            'name' => ['required', 'string', 'max:100'],
            'short_name' => ['nullable', 'string', 'max:10'],
            'country' => ['nullable', 'string', 'max:3'],
        ];
    }
}
