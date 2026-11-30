<?php

declare(strict_types=1);

namespace App\Http\Requests\Tournament;

use App\Enums\TournamentStatus;
use App\Models\Tournament;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateTournamentStatusRequest extends FormRequest
{
    public function authorize(): bool
    {
        $tournamentId = $this->route('tournament');

        if (! $tournamentId) {
            return false;
        }

        $tournament = Tournament::find($tournamentId);

        return $tournament !== null && (int) $tournament->created_by === (int) $this->user()->id;
    }

    public function rules(): array
    {
        return [
            'status' => ['required', Rule::enum(TournamentStatus::class)],
        ];
    }
}

