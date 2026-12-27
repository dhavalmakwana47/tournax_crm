<?php

declare(strict_types=1);

namespace App\Http\Requests\Player;

use Illuminate\Foundation\Http\FormRequest;

class LookupPlayerParticipationRequest extends FormRequest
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
            'tournament_id' => ['nullable', 'integer', 'min:1'],
            'slug' => ['nullable', 'string', 'max:160'],
            'reference_code' => ['required', 'string', 'min:4', 'max:32'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'reference_code.required' => 'Please enter your participation reference code.',
        ];
    }
}
