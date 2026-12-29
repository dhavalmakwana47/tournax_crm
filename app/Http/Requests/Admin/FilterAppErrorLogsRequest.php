<?php

declare(strict_types=1);

namespace App\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;

class FilterAppErrorLogsRequest extends FormRequest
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
            'platform'    => ['nullable', 'string', 'max:100'],
            'app_version' => ['nullable', 'string', 'max:100'],
            'date_from'   => ['nullable', 'date'],
            'date_to'     => ['nullable', 'date'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'date_from.date' => 'Start date must be a valid date.',
            'date_to.date'   => 'End date must be a valid date.',
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'platform'    => 'platform',
            'app_version' => 'app version',
            'date_from'   => 'start date',
            'date_to'     => 'end date',
        ];
    }
}

