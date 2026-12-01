<?php

declare(strict_types=1);

namespace App\DTOs\Blog;

use Illuminate\Support\Str;

final readonly class SaveBlogCategoryDTO
{
    public function __construct(
        public string $name,
        public string $slug,
        public ?string $description,
        public int $sortOrder,
    ) {}

    /**
     * @param array<string, mixed> $validated
     */
    public static function fromArray(array $validated): self
    {
        $name = trim((string) $validated['name']);
        $rawSlug = trim((string) ($validated['slug'] ?? ''));
        $slug = Str::slug($rawSlug !== '' ? $rawSlug : $name);
        if ($slug === '') {
            $slug = 'category-' . Str::lower(Str::random(5));
        }

        $description = trim((string) ($validated['description'] ?? ''));

        return new self(
            name:        $name,
            slug:        $slug,
            description: $description !== '' ? $description : null,
            sortOrder:   (int) ($validated['sort_order'] ?? 0),
        );
    }
}

