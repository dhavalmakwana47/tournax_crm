<?php

declare(strict_types=1);

namespace App\Http\Requests\Template;

use App\Enums\TemplateCategoryTypeEnum;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class ExportTemplatesRequest extends FormRequest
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
        $allowedCategories = array_merge(
            ['all'],
            array_map(static fn (TemplateCategoryTypeEnum $c): string => $c->value, TemplateCategoryTypeEnum::cases()),
        );

        return [
            'category_type' => ['nullable', 'string', Rule::in($allowedCategories)],
            'ids'           => ['nullable', 'array'],
            'ids.*'         => ['integer', 'min:1'],
        ];
    }

    public function resolvedCategory(): ?TemplateCategoryTypeEnum
    {
        $raw = $this->validated('category_type');
        if (! is_string($raw) || $raw === '' || $raw === 'all') {
            return null;
        }

        return TemplateCategoryTypeEnum::tryFrom($raw);
    }

    /**
     * @return list<int>
     */
    public function resolvedIds(): array
    {
        $ids = $this->validated('ids');
        if (! is_array($ids)) {
            return [];
        }

        return array_values(array_unique(array_map('intval', $ids)));
    }
}

