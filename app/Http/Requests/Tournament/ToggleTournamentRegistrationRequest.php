<?php

declare(strict_types=1);

namespace App\Http\Requests\Tournament;

use App\Enums\RoleEnum;
use Illuminate\Foundation\Http\FormRequest;

class ToggleTournamentRegistrationRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->hasRole(RoleEnum::Organizer->value) ?? false;
    }

    public function rules(): array
    {
        return [
            'enabled' => ['required', 'boolean'],
        ];
    }

    public function messages(): array
    {
        return [
            'enabled.required' => 'Please specify whether the registration form should be active.',
            'enabled.boolean'  => 'Registration toggle must be active or inactive.',
        ];
    }
}

