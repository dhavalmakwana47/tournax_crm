<?php

declare(strict_types=1);

namespace App\Http\Requests\Portal;

use Illuminate\Foundation\Http\FormRequest;

class PortalVerifyOtpRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'email' => ['required', 'email'],
            'otp'   => ['required', 'string', 'digits:6'],
        ];
    }

    public function messages(): array
    {
        return [
            'otp.digits' => 'Please enter the exact 6-digit verification code.',
        ];
    }

    public function attributes(): array
    {
        return [
            'email' => 'email address',
            'otp'   => 'verification OTP',
        ];
    }

    protected function prepareForValidation(): void
    {
        $this->merge([
            'email' => trim(strtolower((string) $this->input('email', ''))),
            'otp'   => (string) preg_replace('/\s+/', '', (string) $this->input('otp', '')),
        ]);
    }
}

