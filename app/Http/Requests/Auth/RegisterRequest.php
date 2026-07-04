<?php

declare(strict_types=1);

namespace App\Http\Requests\Auth;

use App\Models\User;
use Illuminate\Contracts\Validation\Validator;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Http\Exceptions\HttpResponseException;
use Illuminate\Support\Facades\Log;
use Illuminate\Validation\Rules\Password;

class RegisterRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        $email    = trim(strtolower((string) $this->input('email', '')));
        $username = trim((string) $this->input('username', ''));

        // If an unverified user already owns this email+username combo,
        // skip unique constraints so we can resend the OTP instead of erroring.
        $existingUnverified = User::where('email', $email)
            ->where('username', $username)
            ->whereNull('email_verified_at')
            ->exists();

        if ($existingUnverified) {
            return [
                'role'     => ['required', 'string', 'in:organizer,player'],
                'name'     => ['required', 'string', 'max:100'],
                'username' => ['required', 'string', 'alpha_dash', 'max:50'],
                'email'    => ['required', 'email', 'max:255'],
                'password' => ['required', 'confirmed', Password::min(8)->mixedCase()->numbers()->symbols()],
            ];
        }

        return [
            'role'     => ['required', 'string', 'in:organizer,player'],
            'name'     => ['required', 'string', 'max:100'],
            'username' => ['required', 'string', 'alpha_dash', 'max:50', 'unique:users,username'],
            'email'    => ['required', 'email', 'max:255', 'unique:users,email'],
            'password' => ['required', 'confirmed', Password::min(8)->mixedCase()->numbers()->symbols()],
        ];
    }

    protected function failedValidation(Validator $validator): never
    {
        Log::error('Validation failed for RegisterRequest', [
            'errors' => $validator->errors(),
            'input'  => $this->all(),
        ]);
        throw new HttpResponseException(response()->json([
            'success' => false,
            'message' => 'Validation failed.',
            'errors'  => $validator->errors(),
        ], 422));
    }
}
