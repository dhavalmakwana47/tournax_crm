<?php

declare(strict_types=1);

namespace App\Http\Requests\Player;

use Illuminate\Foundation\Http\FormRequest;

class ShowPlayerParticipationFormRequest extends FormRequest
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
            'tournament_id' => ['required_without:slug', 'nullable', 'integer', 'min:1'],
            'slug' => ['required_without:tournament_id', 'nullable', 'string', 'max:160'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'tournament_id.required_without' => 'Provide tournament_id or slug.',
            'slug.required_without' => 'Provide tournament_id or slug.',
        ];
    }
}
