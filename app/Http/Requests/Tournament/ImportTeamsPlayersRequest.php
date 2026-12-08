<?php

declare(strict_types=1);

namespace App\Http\Requests\Tournament;

use App\Models\Tournament;
use Illuminate\Foundation\Http\FormRequest;

class ImportTeamsPlayersRequest extends FormRequest
{
    public function authorize(): bool
    {
        $tournamentId = $this->input('tournament_id');
        if (! $tournamentId) {
            return false;
        }

        $tournament = Tournament::find((int) $tournamentId);

        return $tournament !== null && (int) $tournament->created_by === (int) $this->user()?->id;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'tournament_id' => ['required', 'integer', 'exists:tournaments,id'],
            'file'          => ['required', 'file', 'mimes:xlsx,csv,txt', 'max:5120'],
            'skip_existing' => ['sometimes', 'boolean'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'file.required' => 'Please select an Excel (.xlsx) or CSV (.csv) file to import.',
            'file.mimes'    => 'Only .xlsx or .csv spreadsheet files are supported.',
            'file.max'      => 'The spreadsheet file must not exceed 5 MB.',
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'tournament_id' => 'tournament',
            'file'          => 'spreadsheet file',
            'skip_existing' => 'skip existing teams',
        ];
    }
}

