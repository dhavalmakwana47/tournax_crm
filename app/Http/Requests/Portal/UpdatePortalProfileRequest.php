<?php

declare(strict_types=1);

namespace App\Http\Requests\Portal;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdatePortalProfileRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    protected function prepareForValidation(): void
    {
        $username = $this->input('username');
        $avatar   = $this->input('avatar');
        $apiKey   = $this->input('gemini_api_key');

        $this->merge([
            'name'           => is_string($this->input('name')) ? trim($this->input('name')) : $this->input('name'),
            'username'       => is_string($username) && trim($username) !== '' ? trim($username) : null,
            'avatar'         => is_string($avatar) && trim($avatar) !== '' ? trim($avatar) : null,
            'gemini_api_key' => is_string($apiKey) && trim($apiKey) !== '' ? trim($apiKey) : null,
        ]);
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        $userId         = (int) ($this->user()?->id ?? 0);
        $allowedAvatars = array_values(array_unique(array_filter(array_merge(
            (array) config('avatars.defaults', []),
            [$this->user()?->avatar],
        ))));

        return [
            'name'     => ['required', 'string', 'min:2', 'max:100'],
            'username' => [
                'nullable',
                'string',
                'min:3',
                'max:50',
                'regex:/^[a-zA-Z0-9_.-]+$/',
                Rule::unique('users', 'username')->ignore($userId),
            ],
            'avatar'               => ['sometimes', 'nullable', 'string', 'max:500', Rule::in($allowedAvatars)],
            'email'                => ['prohibited'],
            'gemini_api_key'       => ['sometimes', 'nullable', 'string', 'min:20', 'max:255'],
            'clear_gemini_api_key' => ['sometimes', 'boolean'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'name.required'      => 'Full name is required.',
            'name.min'           => 'Full name must be at least 2 characters.',
            'username.min'       => 'Username must be at least 3 characters.',
            'username.regex'     => 'Username may only contain letters, numbers, dots, underscores, and hyphens.',
            'username.unique'    => 'This username is already taken.',
            'avatar.in'          => 'Please select a valid character avatar preset.',
            'email.prohibited'   => 'Email address cannot be changed.',
            'gemini_api_key.min' => 'Gemini API key looks too short (should start with AIza... and be at least 20 characters).',
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'name'           => 'full name',
            'username'       => 'username',
            'email'          => 'email address',
            'gemini_api_key' => 'Gemini API key',
        ];
    }
}

