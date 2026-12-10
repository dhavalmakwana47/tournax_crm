<?php

namespace App\Http\Requests\Portal;

use Illuminate\Foundation\Http\FormRequest;

class UpdateGeminiApiKeyRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    protected function prepareForValidation(): void
    {
        $rawKey = $this->input('gemini_api_key');

        if (is_string($rawKey)) {
            $trimmed = trim($rawKey);
            $this->merge([
                'gemini_api_key' => $trimmed === '' ? null : $trimmed,
            ]);
        }
    }

    /**
     * @return array<string, array<int, string>>
     */
    public function rules(): array
    {
        return [
            'gemini_api_key' => ['required', 'string', 'min:20', 'max:255'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'gemini_api_key.required' => 'Please enter your Gemini API key.',
            'gemini_api_key.min'      => 'The Gemini API key looks too short. Please paste the full key (typically starts with AIza).',
            'gemini_api_key.max'      => 'The Gemini API key cannot exceed 255 characters.',
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'gemini_api_key' => 'Gemini API key',
        ];
    }
}

