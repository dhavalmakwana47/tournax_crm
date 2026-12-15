<?php

declare(strict_types=1);

namespace App\Http\Requests\Player;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class ApiListPlayerMatchesRequest extends FormRequest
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
            'status'   => ['nullable', 'string', Rule::in(['all', 'live', 'upcoming', 'completed'])],
            'match_id' => ['nullable', 'integer', 'min:1'],
        ];
    }
}
