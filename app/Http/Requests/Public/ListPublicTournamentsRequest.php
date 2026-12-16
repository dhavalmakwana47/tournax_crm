<?php

declare(strict_types=1);

namespace App\Http\Requests\Public;

use Illuminate\Foundation\Http\FormRequest;

class ListPublicTournamentsRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'type'    => ['nullable', 'string', 'in:tournaments,scrims'],
            'status'  => ['nullable', 'string', 'in:published,live,completed,all'],
            'search'  => ['nullable', 'string', 'max:100'],
            'game_id' => ['nullable', 'integer', 'min:1'],
            'date'    => ['nullable', 'date'],
        ];
    }

    public function messages(): array
    {
        return [
            'status.in'       => 'Selected tournament status filter is invalid.',
            'search.max'      => 'Search query cannot exceed 100 characters.',
            'game_id.integer' => 'Selected game filter is invalid.',
        ];
    }

    public function attributes(): array
    {
        return [
            'status'  => 'status filter',
            'search'  => 'search query',
            'game_id' => 'game',
        ];
    }
}

