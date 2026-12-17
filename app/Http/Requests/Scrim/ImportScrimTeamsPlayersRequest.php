<?php

declare(strict_types=1);

namespace App\Http\Requests\Scrim;

use App\Models\ScrimSession;
use Illuminate\Foundation\Http\FormRequest;

class ImportScrimTeamsPlayersRequest extends FormRequest
{
    public function authorize(): bool
    {
        $sessionId = (int) $this->route('session');
        if ($sessionId <= 0) {
            return false;
        }

        $session = ScrimSession::with('series:id,created_by')->find($sessionId);

        return $session !== null
            && (int) ($session->series?->created_by ?? 0) === (int) $this->user()?->id;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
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
}

