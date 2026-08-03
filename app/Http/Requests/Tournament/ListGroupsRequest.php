<?php

declare(strict_types=1);

namespace App\Http\Requests\Tournament;

use Illuminate\Foundation\Http\FormRequest;

class ListGroupsRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'round_id' => ['required', 'integer', 'exists:rounds,id'],
            'per_page' => ['sometimes', 'integer', 'min:1', 'max:100'],
        ];
    }
}
