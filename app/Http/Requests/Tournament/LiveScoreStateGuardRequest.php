<?php

declare(strict_types=1);

namespace App\Http\Requests\Tournament;

use Illuminate\Foundation\Http\FormRequest;

class LiveScoreStateGuardRequest extends FormRequest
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
            'expected_version' => ['nullable', 'integer', 'min:0'],
        ];
    }

    public function expectedVersion(): ?int
    {
        $val = $this->validated('expected_version');

        return $val !== null ? (int) $val : null;
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'expected_version.integer' => 'Invalid match sync version.',
            'expected_version.min'     => 'Invalid match sync version.',
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'expected_version' => 'match sync version',
        ];
    }
}

