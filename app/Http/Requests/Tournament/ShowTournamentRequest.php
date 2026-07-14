<?php

declare(strict_types=1);

namespace App\Http\Requests\Tournament;

use App\Models\Tournament;
use Illuminate\Foundation\Http\FormRequest;

class ShowTournamentRequest extends FormRequest
{
    public function authorize(): bool
    {
        $tournament = Tournament::find($this->input('tournament_id'));

        return $tournament !== null && $tournament->created_by === $this->user()->id;
    }

    public function rules(): array
    {
        return [
            'tournament_id' => ['required', 'integer', 'exists:tournaments,id'],
        ];
    }
}
