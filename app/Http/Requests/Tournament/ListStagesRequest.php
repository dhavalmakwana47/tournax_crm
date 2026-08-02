<?php

declare(strict_types=1);

namespace App\Http\Requests\Tournament;

use Illuminate\Foundation\Http\FormRequest;

class ListStagesRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'tournament_id' => ['required', 'integer', 'exists:tournaments,id'],
            'per_page'      => ['sometimes', 'integer', 'min:1', 'max:100'],
        ];
    }
}
