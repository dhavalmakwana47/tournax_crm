<?php

declare(strict_types=1);

namespace App\Http\Requests\Auth;

use Illuminate\Contracts\Validation\Validator;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Http\Exceptions\HttpResponseException;

class LoginRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'email_or_username' => ['required', 'string', 'max:255'],
            'password'          => ['required', 'string'],
            'device_id'         => ['nullable', 'string', 'max:255'],
            'device_name'       => ['nullable', 'string', 'max:255'],
            'platform'          => ['nullable', 'string', 'in:ios,android,web'],
            'app_version'       => ['nullable', 'string', 'max:20'],
            'os_version'        => ['nullable', 'string', 'max:20'],
            'fcm_token'         => ['nullable', 'string', 'max:500'],
        ];
    }

    public function prepareForValidation(): void
    {
        if ($this->has('email_or_username')) {
            $this->merge([
                'email_or_username' => trim((string) $this->input('email_or_username')),
            ]);
        }
    }

    protected function failedValidation(Validator $validator): never
    {
        throw new HttpResponseException(response()->json([
            'success' => false,
            'message' => 'Validation failed.',
            'errors'  => $validator->errors(),
        ], 422));
    }
}
