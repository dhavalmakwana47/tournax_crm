<?php

declare(strict_types=1);

namespace App\Http\Requests\Public;

use App\DTOs\Tournament\CastPollVoteDTO;
use Illuminate\Foundation\Http\FormRequest;

class CastPollVoteRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        if (! $this->has('option_ids') && $this->filled('option_id')) {
            $this->merge([
                'option_ids' => [(int) $this->input('option_id')],
            ]);
        }
    }

    public function rules(): array
    {
        return [
            'option_ids' => ['required', 'array', 'min:1', 'max:32'],
            'option_ids.*' => ['required', 'integer', 'min:1'],
        ];
    }

    public function messages(): array
    {
        return [
            'option_ids.required' => 'Please select at least one option before submitting your vote.',
            'option_ids.min' => 'Please select at least one option before submitting your vote.',
        ];
    }

    public function attributes(): array
    {
        return [
            'option_ids' => 'selected options',
        ];
    }

    public function toDTO(string $voterKey): CastPollVoteDTO
    {
        $optionIds = array_values(array_unique(array_map(
            static fn ($id): int => (int) $id,
            (array) $this->validated('option_ids', [])
        )));

        return new CastPollVoteDTO(
            optionIds: $optionIds,
            userId: $this->user()?->id,
            voterKey: $voterKey,
        );
    }
}
