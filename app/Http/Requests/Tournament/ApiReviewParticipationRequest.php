<?php

declare(strict_types=1);

namespace App\Http\Requests\Tournament;

use Illuminate\Foundation\Http\FormRequest;

class ApiReviewParticipationRequest extends FormRequest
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
            'request_id' => ['required', 'integer', 'min:1'],
            'rejection_reason' => ['nullable', 'string', 'max:255'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'request_id.required' => 'Participation request ID is required.',
        ];
    }
}
