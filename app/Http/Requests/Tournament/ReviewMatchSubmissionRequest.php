<?php

declare(strict_types=1);

namespace App\Http\Requests\Tournament;

use App\Enums\MatchSubmissionStatus;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class ReviewMatchSubmissionRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'status'         => ['required', 'string', Rule::in([MatchSubmissionStatus::Approved->value, MatchSubmissionStatus::Rejected->value])],
            'organizer_note' => ['nullable', 'string', 'max:1000'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'status.in'          => 'Review decision must be approved or rejected.',
            'organizer_note.max' => 'Organizer review note cannot exceed 1000 characters.',
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'status'         => 'review decision',
            'organizer_note' => 'organizer review note',
        ];
    }
}

