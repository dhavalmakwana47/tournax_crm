<?php

declare(strict_types=1);

namespace App\Http\Requests\Tournament;

use App\Models\GameMatch;
use App\Support\OrganizerMatchAuthorization;
use Illuminate\Foundation\Http\FormRequest;

class ImportMatchResultsRequest extends FormRequest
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
        ])->find((int) $matchId);

        return $match !== null && OrganizerMatchAuthorization::owns($match, $this->user());
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'match_id' => ['required', 'integer', 'exists:matches,id'],
            'file'     => ['required', 'file', 'mimes:xlsx,csv,txt', 'max:5120'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'file.required' => 'Please select a 2-sheet Excel (.xlsx) or CSV (.csv) match results file to import.',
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
            'match_id' => 'match',
            'file'     => 'results spreadsheet',
        ];
    }
}

