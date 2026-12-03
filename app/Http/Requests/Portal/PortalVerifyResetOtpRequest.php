<?php

declare(strict_types=1);

namespace App\Http\Requests\Portal;

use Illuminate\Foundation\Http\FormRequest;

class PortalVerifyResetOtpRequest extends FormRequest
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
            'email' => ['required', 'email'],
            'otp'   => ['required', 'string', 'digits:6'],
            'role'  => ['required', 'string', 'in:player,organizer'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'otp.digits' => 'Please enter the exact 6-digit reset OTP.',
            'role.in'    => 'Please select either Player or Organizer portal.',
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'email' => 'email address',
            'otp'   => 'reset OTP',
            'role'  => 'portal role',
        ];
    }

    protected function prepareForValidation(): void
    {
        $this->merge([
            'email' => trim(strtolower((string) $this->input('email', ''))),
            'otp'   => (string) preg_replace('/\s+/', '', (string) $this->input('otp', '')),
            'role'  => trim(strtolower((string) $this->input('role', 'player'))),
        ]);
    }
}

