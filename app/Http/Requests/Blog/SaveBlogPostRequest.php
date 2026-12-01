<?php

declare(strict_types=1);

namespace App\Http\Requests\Blog;

use App\Enums\BlogCtaType;
use App\Enums\BlogPostStatus;
use App\Enums\BlogPostType;
use App\Rules\MaxRichTextLength;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class SaveBlogPostRequest extends FormRequest
{
    public const CONTENT_MAX_LENGTH = 50000;
    public const COVER_MAX_KB = 2048;

    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    protected function prepareForValidation(): void
    {
        $rawSlug = trim((string) $this->input('slug', ''));
        $rawTitle = trim((string) $this->input('title', ''));

        $this->merge([
            'title' => $rawTitle,
            'slug'  => Str::slug($rawSlug !== '' ? $rawSlug : $rawTitle),
        ]);
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        $postId = (int) ($this->route('blog') ?? $this->route('post') ?? 0);

        return [
            'title'              => ['required', 'string', 'min:4', 'max:200'],
            'slug'               => [
                'required',
                'string',
                'max:220',
                'regex:/^[a-z0-9]+(?:-[a-z0-9]+)*$/',
                Rule::unique('blog_posts', 'slug')->ignore($postId),
            ],
            'blog_category_id'   => ['nullable', 'integer', 'exists:blog_categories,id'],
            'game_id'            => ['nullable', 'integer', 'exists:games,id'],
            'post_type'          => ['required', Rule::enum(BlogPostType::class)],
            'excerpt'            => ['nullable', 'string', 'max:500'],
            'content'            => ['required', 'string', new MaxRichTextLength(self::CONTENT_MAX_LENGTH)],
            'cover_image'        => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:' . self::COVER_MAX_KB],
            'remove_cover_image' => ['sometimes', 'boolean'],
            'tags_input'         => ['nullable', 'string', 'max:400'],
            'cta_type'           => ['required', Rule::enum(BlogCtaType::class)],
            'cta_label'          => ['nullable', 'string', 'max:120'],
            'cta_url'            => ['nullable', 'string', 'max:255'],
            'meta_title'         => ['nullable', 'string', 'max:160'],
            'meta_description'   => ['nullable', 'string', 'max:320'],
            'status'             => ['required', Rule::enum(BlogPostStatus::class)],
            'is_featured'        => ['sometimes', 'boolean'],
            'published_at'       => ['nullable', 'date'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'slug.regex'    => 'Slug must use lowercase letters, numbers, and hyphens only.',
            'slug.unique'   => 'Another article is already using this URL slug.',
            'content.required' => 'Article content is required.',
        ];
    }
}

