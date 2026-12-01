<?php

declare(strict_types=1);

namespace App\DTOs\Blog;

use App\Enums\BlogCtaType;
use App\Enums\BlogPostStatus;
use App\Enums\BlogPostType;
use App\Services\RichTextSanitizer;
use Carbon\CarbonImmutable;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Str;

final readonly class SaveBlogPostDTO
{
    private const WORDS_PER_MINUTE = 200;

    /**
     * @param array<int, string> $tags
     */
    public function __construct(
        public string $title,
        public string $slug,
        public ?int $blogCategoryId,
        public ?int $gameId,
        public BlogPostType $postType,
        public ?string $excerpt,
        public string $content,
        public BlogCtaType $ctaType,
        public ?string $ctaLabel,
        public ?string $ctaUrl,
        public ?string $metaTitle,
        public ?string $metaDescription,
        public BlogPostStatus $status,
        public bool $isFeatured,
        public int $readTimeMinutes,
        public ?CarbonImmutable $publishedAt,
        public array $tags,
        public ?UploadedFile $coverImage = null,
        public bool $removeCoverImage = false,
    ) {}

    /**
     * @param array<string, mixed> $validated
     */
    public static function fromArray(
        array $validated,
        ?UploadedFile $coverImage = null,
        ?RichTextSanitizer $sanitizer = null,
    ): self {
        $sanitizer ??= new RichTextSanitizer();

        $title = trim((string) $validated['title']);
        $rawSlug = trim((string) ($validated['slug'] ?? ''));
        $slug = Str::slug($rawSlug !== '' ? $rawSlug : $title);
        if ($slug === '') {
            $slug = 'article-' . Str::lower(Str::random(6));
        }

        $sanitizedContent = $sanitizer->sanitize((string) $validated['content']) ?? '';
        $plainContent = trim(preg_replace('/\s+/', ' ', strip_tags($sanitizedContent)) ?? '');

        $rawExcerpt = trim((string) ($validated['excerpt'] ?? ''));
        $excerpt = $rawExcerpt !== ''
            ? $rawExcerpt
            : ($plainContent !== '' ? Str::limit($plainContent, 220) : null);

        $wordCount = $plainContent !== '' ? str_word_count($plainContent) : 0;
        $readTime = max(1, (int) ceil($wordCount / self::WORDS_PER_MINUTE));

        $status = BlogPostStatus::from((string) ($validated['status'] ?? BlogPostStatus::Draft->value));
        $publishedAtInput = trim((string) ($validated['published_at'] ?? ''));
        $publishedAt = $publishedAtInput !== ''
            ? CarbonImmutable::parse($publishedAtInput)
            : ($status === BlogPostStatus::Published ? CarbonImmutable::now() : null);

        $tags = self::parseTags($validated['tags_input'] ?? '');

        return new self(
            title:            $title,
            slug:             $slug,
            blogCategoryId:   isset($validated['blog_category_id']) && $validated['blog_category_id'] !== '' ? (int) $validated['blog_category_id'] : null,
            gameId:           isset($validated['game_id']) && $validated['game_id'] !== '' ? (int) $validated['game_id'] : null,
            postType:         BlogPostType::from((string) ($validated['post_type'] ?? BlogPostType::News->value)),
            excerpt:          $excerpt,
            content:          $sanitizedContent,
            ctaType:          BlogCtaType::from((string) ($validated['cta_type'] ?? BlogCtaType::Tournaments->value)),
            ctaLabel:         self::nullableTrim($validated['cta_label'] ?? null),
            ctaUrl:           self::nullableTrim($validated['cta_url'] ?? null),
            metaTitle:        self::nullableTrim($validated['meta_title'] ?? null),
            metaDescription:  self::nullableTrim($validated['meta_description'] ?? null),
            status:           $status,
            isFeatured:       (bool) ($validated['is_featured'] ?? false),
            readTimeMinutes:  $readTime,
            publishedAt:      $publishedAt,
            tags:             $tags,
            coverImage:       $coverImage,
            removeCoverImage: (bool) ($validated['remove_cover_image'] ?? false),
        );
    }

    /**
     * @return array<int, string>
     */
    private static function parseTags(mixed $rawTags): array
    {
        $items = is_array($rawTags) ? $rawTags : explode(',', (string) $rawTags);
        $clean = [];

        foreach ($items as $item) {
            $trimmed = trim((string) $item);
            if ($trimmed !== '') {
                $clean[] = Str::limit($trimmed, 60, '');
            }
        }

        return array_values(array_unique($clean));
    }

    private static function nullableTrim(mixed $value): ?string
    {
        $trimmed = trim((string) ($value ?? ''));

        return $trimmed !== '' ? $trimmed : null;
    }
}

