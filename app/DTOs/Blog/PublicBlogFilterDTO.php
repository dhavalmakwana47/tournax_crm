<?php

declare(strict_types=1);

namespace App\DTOs\Blog;

use App\Enums\BlogPostType;

final readonly class PublicBlogFilterDTO
{
    public function __construct(
        public ?string $search = null,
        public ?string $categorySlug = null,
        public ?string $tagSlug = null,
        public ?string $postType = null,
        public int $perPage = 9,
    ) {}

    /**
     * @param array<string, mixed> $validated
     */
    public static function fromArray(
        array $validated,
        ?string $categorySlug = null,
        ?string $tagSlug = null,
    ): self {
        $search = isset($validated['search']) ? trim((string) $validated['search']) : '';

        $rawType = isset($validated['type']) ? trim((string) $validated['type']) : '';
        $validTypes = array_map(static fn (BlogPostType $t): string => $t->value, BlogPostType::cases());
        $postType = in_array($rawType, $validTypes, true) ? $rawType : null;

        $category = $categorySlug ?? (isset($validated['category']) ? trim((string) $validated['category']) : '');
        $tag = $tagSlug ?? (isset($validated['tag']) ? trim((string) $validated['tag']) : '');

        return new self(
            search:       $search !== '' ? $search : null,
            categorySlug: $category !== '' ? $category : null,
            tagSlug:      $tag !== '' ? $tag : null,
            postType:     $postType,
            perPage:      9,
        );
    }
}

