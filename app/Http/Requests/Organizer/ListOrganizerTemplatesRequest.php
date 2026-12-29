<?php

declare(strict_types=1);

namespace App\Http\Requests\Organizer;

use App\Enums\TemplateCategoryTypeEnum;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class ListOrganizerTemplatesRequest extends FormRequest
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
        $allowed = array_merge(
            ['all'],
            array_map(static fn (TemplateCategoryTypeEnum $c): string => $c->value, TemplateCategoryTypeEnum::cases()),
        );

        return [
            'category_type' => ['nullable', 'string', Rule::in($allowed)],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'category_type.in' => 'Unsupported template category.',
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'category_type' => 'template category',
        ];
    }
}

