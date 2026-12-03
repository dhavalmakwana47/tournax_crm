<?php

declare(strict_types=1);

namespace App\Http\Requests\Portal;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rules\Password;

class PortalResetPasswordRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'reset_token' => ['required', 'string'],
            'role'        => ['required', 'string', 'in:player,organizer'],
            'password'    => ['required', 'string', 'confirmed', Password::min(8)->mixedCase()->numbers()->symbols()],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'reset_token.required' => 'Your password reset session has expired. Request a new OTP.',
            'password.confirmed'   => 'Password confirmation does not match.',
            'role.in'              => 'Please select either Player or Organizer portal.',
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'reset_token' => 'reset token',
            'password'    => 'new password',
            'role'        => 'portal role',
        ];
    }

    protected function prepareForValidation(): void
    {
        $this->merge([
            'role' => trim(strtolower((string) $this->input('role', 'player'))),
        ]);
    }
}

