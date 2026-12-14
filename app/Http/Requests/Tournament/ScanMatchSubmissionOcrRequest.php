<?php

declare(strict_types=1);

namespace App\Http\Requests\Tournament;

use App\Enums\OcrDriver;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class ScanMatchSubmissionOcrRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'driver'        => ['sometimes', 'nullable', 'string', Rule::enum(OcrDriver::class)],
            'starting_rank' => ['sometimes', 'nullable', 'integer', 'min:1', 'max:100'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'driver'            => 'Selected OCR engine must be tesseract or gemini.',
            'starting_rank.min' => 'Starting rank must be at least 1.',
            'starting_rank.max' => 'Starting rank cannot exceed 100.',
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'driver'        => 'OCR engine',
            'starting_rank' => 'starting rank',
        ];
    }
}

