<?php

declare(strict_types=1);

namespace App\Http\Requests\Portal;

use App\Repositories\Contracts\UserRepositoryInterface;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rules\Password;

class PortalRegisterRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(UserRepositoryInterface $userRepository): array
    {
        $email    = trim(strtolower((string) $this->input('email', '')));
        $username = trim((string) $this->input('username', ''));

        // Allow unverified users to re-trigger OTP verification instead of blocking on uniqueness.
        $isExistingUnverified = $email !== '' && $username !== ''
            && $userRepository->hasUnverifiedAccount($email, $username);

        return [
            'role'     => ['required', 'string', 'in:player,organizer'],
            'name'     => ['required', 'string', 'max:100'],
            'username' => $isExistingUnverified
                ? ['required', 'string', 'alpha_dash', 'max:50']
                : ['required', 'string', 'alpha_dash', 'max:50', 'unique:users,username'],
            'email'    => $isExistingUnverified
                ? ['required', 'email', 'max:255']
                : ['required', 'email', 'max:255', 'unique:users,email'],
            'password' => ['required', 'confirmed', Password::min(8)->mixedCase()->numbers()->symbols()],
        ];
    }

    public function messages(): array
    {
        return [
            'role.in' => 'Please choose either Player or Organizer.',
        ];
    }

    public function attributes(): array
    {
        return [
            'name'     => 'full name',
            'username' => 'username',
            'email'    => 'email address',
            'password' => 'password',
        ];
    }

    protected function prepareForValidation(): void
    {
        $this->merge([
            'email'    => trim(strtolower((string) $this->input('email', ''))),
            'username' => trim((string) $this->input('username', '')),
            'name'     => trim((string) $this->input('name', '')),
        ]);
    }
}

