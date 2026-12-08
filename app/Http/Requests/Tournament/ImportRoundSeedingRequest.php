<?php

declare(strict_types=1);

namespace App\Http\Requests\Tournament;

use App\Models\Round;
use Illuminate\Foundation\Http\FormRequest;

class ImportRoundSeedingRequest extends FormRequest
{
    public function authorize(): bool
    {
        $roundId = $this->input('round_id');
        if (! $roundId) {
            return false;
        }

        $round = Round::with('stage.tournament')->find((int) $roundId);

        return $round !== null && (int) $round->stage?->tournament?->created_by === (int) $this->user()?->id;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'round_id'         => ['required', 'integer', 'exists:rounds,id'],
            'file'             => ['required', 'file', 'mimes:xlsx,csv,txt', 'max:5120'],
            'replace_existing' => ['sometimes', 'boolean'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'file.required' => 'Please select an Excel (.xlsx) or CSV (.csv) seeding file to import.',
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
            'round_id'         => 'round',
            'file'             => 'seeding spreadsheet',
            'replace_existing' => 'replace existing assignments',
        ];
    }
}

