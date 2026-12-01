<?php

declare(strict_types=1);

namespace App\Http\Requests\Tournament;

use App\Enums\RoleEnum;
use Illuminate\Foundation\Http\FormRequest;

class ReviewParticipationRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->hasRole(RoleEnum::Organizer->value) ?? false;
    }

    public function rules(): array
    {
        return [
            'request_id'       => ['required', 'integer', 'exists:tournament_participation_requests,id'],
            'rejection_reason' => ['nullable', 'string', 'max:255'],
        ];
    }

    public function messages(): array
    {
        return [
            'request_id.required' => 'Participation request ID is required.',
            'request_id.exists'   => 'Participation request was not found.',
        ];
    }
}

