<?php

declare(strict_types=1);

namespace App\Http\Requests\Tournament;

use App\Enums\OcrDriver;
use App\Repositories\Contracts\MatchRepositoryInterface;
use App\Support\OrganizerMatchAuthorization;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Throwable;

class ParseMatchResultsOcrRequest extends FormRequest
{
    public function authorize(): bool
    {
        $matchId = $this->input('match_id');
        if (! $matchId) {
            return false;
        }

        try {
            $match = app(MatchRepositoryInterface::class)->findWithResultRelations((int) $matchId);
        } catch (Throwable) {
            return false;
        }

        return OrganizerMatchAuthorization::owns($match, $this->user());
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'match_id'      => ['required', 'integer', 'exists:matches,id'],
            'images'        => ['required', 'array', 'min:1', 'max:6'],
            'images.*'      => ['required', 'file', 'image', 'mimes:jpg,jpeg,png,webp', 'max:6144'],
            'starting_rank' => ['sometimes', 'nullable', 'integer', 'min:1', 'max:100'],
            'driver'        => ['sometimes', 'nullable', 'string', Rule::enum(OcrDriver::class)],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'images.required'   => 'Please upload at least one match scoreboard screenshot.',
            'images.max'        => 'You can scan up to 6 screenshots per request.',
            'images.*.image'    => 'Every uploaded file must be a valid image.',
            'images.*.mimes'    => 'Only JPG, JPEG, PNG, and WEBP screenshots are supported.',
            'images.*.max'      => 'Each screenshot must not exceed 6 MB.',
            'starting_rank.min' => 'Starting rank must be at least 1.',
            'starting_rank.max' => 'Starting rank cannot exceed 100.',
            'driver'            => 'Selected OCR engine must be tesseract or gemini.',
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'match_id'      => 'match',
            'images'        => 'scoreboard screenshots',
            'images.*'      => 'scoreboard screenshot',
            'starting_rank' => 'starting rank',
            'driver'        => 'OCR engine',
        ];
    }
}
