<?php

declare(strict_types=1);

namespace App\Http\Requests\Blog;

use App\Enums\BlogPostType;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class ListPublicBlogRequest extends FormRequest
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
        $types = array_map(static fn (BlogPostType $t): string => $t->value, BlogPostType::cases());

        return [
            'search'   => ['nullable', 'string', 'max:100'],
            'category' => ['nullable', 'string', 'max:120'],
            'tag'      => ['nullable', 'string', 'max:100'],
            'type'     => ['nullable', 'string', Rule::in($types)],
        ];
    }
}

