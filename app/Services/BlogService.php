<?php

declare(strict_types=1);

namespace App\Services;

use App\DTOs\Blog\PublicBlogFilterDTO;
use App\DTOs\Blog\SaveBlogCategoryDTO;
use App\DTOs\Blog\SaveBlogPostDTO;
use App\Enums\BlogCtaType;
use App\Enums\BlogPostType;
use App\Enums\TournamentStatus;
use App\Http\Resources\Tournament\PublicTournamentResource;
use App\Models\BlogCategory;
use App\Models\BlogPost;
use App\Models\BlogTag;
use App\Repositories\Contracts\BlogRepositoryInterface;
use App\Repositories\Contracts\GameRepositoryInterface;
use App\Repositories\Contracts\TournamentRepositoryInterface;
use Illuminate\Contracts\Filesystem\Factory as FilesystemFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\Log;

final readonly class BlogService
{
    private const COVER_DIRECTORY = 'blog-covers';
    private const PUBLIC_DISK = 'public';

    public function __construct(
        private BlogRepositoryInterface $blogRepository,
        private GameRepositoryInterface $gameRepository,
        private TournamentRepositoryInterface $tournamentRepository,
        private FilesystemFactory $filesystem,
    ) {}

    public function datatableQuery(): Builder
    {
        return $this->blogRepository->datatableQuery();
    }

    /**
     * @return array{totalPosts: int, publishedPosts: int, draftPosts: int, totalViews: int, topPostTitle: ?string, topPostViews: int}
     */
    public function getAdminStats(): array
    {
        return $this->blogRepository->adminStats();
    }

    /**
     * @return array{categories: Collection, games: Collection, postTypes: array<int, BlogPostType>, ctaTypes: array<int, BlogCtaType>}
     */
    public function getAdminFormOptions(): array
    {
        return [
            'categories' => $this->blogRepository->allCategories(),
            'games'      => $this->gameRepository->allActive(),
            'postTypes'  => BlogPostType::cases(),
            'ctaTypes'   => BlogCtaType::cases(),
        ];
    }

    public function getPostForAdminEdit(int $postId): BlogPost
    {
        return $this->blogRepository->findPostByIdOrFail($postId);
    }

    public function createPost(SaveBlogPostDTO $dto, int $authorId): BlogPost
    {
        $coverPath = $this->resolveCoverPath(null, $dto);
        $post = $this->blogRepository->createPost($dto, $authorId, $coverPath);

        Log::info('Admin created blog post', [
            'post_id'   => $post->id,
            'author_id' => $authorId,
            'slug'      => $post->slug,
        ]);

        return $post;
    }

    public function updatePost(int $postId, SaveBlogPostDTO $dto): BlogPost
    {
        $post = $this->blogRepository->findPostByIdOrFail($postId);
        $coverPath = $this->resolveCoverPath($post, $dto);
        $updated = $this->blogRepository->updatePost($post, $dto, $coverPath);

        Log::info('Admin updated blog post', ['post_id' => $updated->id, 'slug' => $updated->slug]);

        return $updated;
    }

    public function deletePost(int $postId): void
    {
        $post = $this->blogRepository->findPostByIdOrFail($postId);

        if ($post->cover_image_path && ! str_starts_with($post->cover_image_path, 'http')) {
            $this->filesystem->disk(self::PUBLIC_DISK)->delete($post->cover_image_path);
        }

        $this->blogRepository->deletePost($post);

        Log::info('Admin deleted blog post', ['post_id' => $postId]);
    }

    public function getCategoriesForAdmin(): Collection
    {
        return $this->blogRepository->allCategories();
    }

    public function createCategory(SaveBlogCategoryDTO $dto): BlogCategory
    {
        return $this->blogRepository->createCategory($dto);
    }

    public function updateCategory(int $categoryId, SaveBlogCategoryDTO $dto): BlogCategory
    {
        $category = $this->blogRepository->findCategoryByIdOrFail($categoryId);

        return $this->blogRepository->updateCategory($category, $dto);
    }

    public function deleteCategory(int $categoryId): void
    {
        $category = $this->blogRepository->findCategoryByIdOrFail($categoryId);
        $this->blogRepository->deleteCategory($category);
    }

    /**
     * @return array<string, mixed>
     */
    public function getPublicListingData(PublicBlogFilterDTO $filters): array
    {
        $activeCategory = $filters->categorySlug !== null
            ? $this->blogRepository->findCategoryBySlugOrFail($filters->categorySlug)
            : null;
        $activeTag = $filters->tagSlug !== null
            ? $this->blogRepository->findTagBySlugOrFail($filters->tagSlug)
            : null;

        $posts = $this->blogRepository->paginatePublishedFiltered($filters);
        $featured = ($filters->search === null && $activeCategory === null && $activeTag === null && $filters->postType === null)
            ? $this->blogRepository->getFeaturedPublished(2)
            : new Collection();

        return [
            'posts'          => $posts,
            'featuredPosts'  => $featured,
            'categories'     => $this->blogRepository->allCategoriesWithPublishedCount(),
            'tags'           => $this->blogRepository->allTagsWithPublishedCount(),
            'activeCategory' => $activeCategory,
            'activeTag'      => $activeTag,
            'seo'            => $this->buildListingSeo($filters, $activeCategory, $activeTag),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public function getPublicArticleData(string $slug, bool $incrementViews = true): array
    {
        $post = $this->blogRepository->findPublishedBySlug($slug);

        if ($incrementViews) {
            $this->blogRepository->incrementViews($post);
        }

        return [
            'post'         => $post,
            'relatedPosts' => $this->blogRepository->getRelatedPublished($post, 3),
            'ctaWidget'    => $this->buildCtaWidget($post),
            'seo'          => $this->buildArticleSeo($post),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function buildCtaWidget(BlogPost $post): array
    {
        $ctaType = $post->cta_type instanceof BlogCtaType
            ? $post->cta_type
            : (BlogCtaType::tryFrom((string) $post->cta_type) ?? BlogCtaType::Tournaments);

        if ($ctaType === BlogCtaType::None) {
            return ['type' => BlogCtaType::None->value];
        }

        if ($ctaType === BlogCtaType::OrganizerSignup) {
            return [
                'type'        => BlogCtaType::OrganizerSignup->value,
                'badge'       => 'For Tournament Organizers',
                'title'       => $post->cta_label ?: 'Host & Stream Your Next Championship on TournaX',
                'description' => 'Create stages, open team registration links, automate lobby seeding, and broadcast live OBS leaderboards in minutes.',
                'buttonLabel' => 'Start Hosting Free',
                'buttonUrl'   => $post->cta_url ?: '/portal/register?role=organizer',
                'tournaments' => [],
            ];
        }

        if ($ctaType === BlogCtaType::Custom && $post->cta_url) {
            return [
                'type'        => BlogCtaType::Custom->value,
                'badge'       => 'Featured Action',
                'title'       => $post->cta_label ?: 'Explore TournaX Championships',
                'description' => 'Compete in verified brackets or organize your own community tournament.',
                'buttonLabel' => $post->cta_label ?: 'Learn More',
                'buttonUrl'   => $post->cta_url,
                'tournaments' => [],
            ];
        }

        $allowed = [TournamentStatus::Published->value, TournamentStatus::Live->value];
        $paginator = $this->tournamentRepository->paginatePublicShowcase(
            perPage: 3,
            allowedStatuses: $allowed,
            status: TournamentStatus::Published->value,
            search: null,
            gameId: $post->game_id,
        );

        if ($paginator->isEmpty() && $post->game_id !== null) {
            $paginator = $this->tournamentRepository->paginatePublicShowcase(
                perPage: 3,
                allowedStatuses: $allowed,
                status: null,
                search: null,
                gameId: null,
            );
        }

        $gameLabel = $post->game?->name;

        return [
            'type'        => BlogCtaType::Tournaments->value,
            'badge'       => $gameLabel ? "{$gameLabel} Open Lobbies" : 'Live & Upcoming Events',
            'title'       => $post->cta_label ?: ($gameLabel ? "Join Upcoming {$gameLabel} Tournaments on TournaX" : 'Join Upcoming Tournaments on TournaX'),
            'description' => 'Browse verified lobbies, register your squad roster online, and track live standings.',
            'buttonLabel' => $gameLabel ? "Browse {$gameLabel} Tournaments" : 'Explore All Tournaments',
            'buttonUrl'   => $post->cta_url ?: ($post->game_id ? "/tournaments?game_id={$post->game_id}" : '/tournaments'),
            'tournaments' => PublicTournamentResource::collection($paginator)->resolve(),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function buildListingSeo(
        PublicBlogFilterDTO $filters,
        ?BlogCategory $category,
        ?BlogTag $tag,
    ): array {
        $title = 'Esports News, Patch Notes & Scrim Guides — TournaX Blog';
        $description = 'Read trending esports meta breakdowns, tournament recaps, custom room hosting playbooks, and scrim guides on TournaX.';
        $canonical = url('/blog');

        if ($category) {
            $title = "{$category->name} Esports News & Guides — TournaX Blog";
            $description = $category->description ?: "Latest {$category->name} guides, patch breakdowns, and tournament coverage on TournaX.";
            $canonical = url('/blog/category/' . $category->slug);
        } elseif ($tag) {
            $title = "#{$tag->name} Esports Articles — TournaX Blog";
            $description = "Browse TournaX esports coverage and guides tagged #{$tag->name}.";
            $canonical = url('/blog/tag/' . $tag->slug);
        } elseif ($filters->postType !== null) {
            $typeEnum = BlogPostType::tryFrom($filters->postType);
            if ($typeEnum) {
                $title = "{$typeEnum->label()} — TournaX Blog";
            }
        }

        return [
            'title'       => $title,
            'description' => $description,
            'canonical'   => $canonical,
            'ogType'      => 'website',
            'image'       => null,
            'schema'      => [
                '@context'    => 'https://schema.org',
                '@type'       => 'Blog',
                'name'        => $title,
                'description' => $description,
                'url'         => $canonical,
                'publisher'   => [
                    '@type' => 'Organization',
                    'name'  => 'TournaX',
                    'url'   => url('/'),
                ],
            ],
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function buildArticleSeo(BlogPost $post): array
    {
        $title = $post->meta_title ?: "{$post->title} — TournaX";
        $description = $post->meta_description ?: ($post->excerpt ?: 'Read the latest esports coverage and tournament guides on TournaX.');
        $canonical = url('/blog/' . $post->slug);
        $coverPath = $post->coverImagePublicUrl();
        $coverUrl = $coverPath ? url($coverPath) : null;

        $postType = $post->post_type instanceof BlogPostType
            ? $post->post_type
            : (BlogPostType::tryFrom((string) $post->post_type) ?? BlogPostType::News);

        $schema = array_filter([
            '@context'         => 'https://schema.org',
            '@type'            => $postType->schemaType(),
            'headline'         => $post->title,
            'description'      => $description,
            'image'            => $coverUrl ? [$coverUrl] : null,
            'datePublished'    => ($post->published_at ?? $post->created_at)?->toIso8601String(),
            'dateModified'     => $post->updated_at?->toIso8601String(),
            'articleSection'   => $post->category?->name ?? $postType->label(),
            'keywords'         => $post->relationLoaded('tags') && $post->tags->isNotEmpty()
                ? $post->tags->pluck('name')->implode(', ')
                : null,
            'author'           => [
                '@type' => 'Person',
                'name'  => $post->author?->name ?? 'TournaX Editorial',
            ],
            'publisher'        => [
                '@type' => 'Organization',
                'name'  => 'TournaX',
                'url'   => url('/'),
            ],
            'mainEntityOfPage' => [
                '@type' => 'WebPage',
                '@id'   => $canonical,
            ],
        ], static fn ($value) => $value !== null);

        return [
            'title'       => $title,
            'description' => $description,
            'canonical'   => $canonical,
            'ogType'      => 'article',
            'image'       => $coverUrl,
            'schema'      => $schema,
        ];
    }

    private function resolveCoverPath(?BlogPost $existing, SaveBlogPostDTO $dto): ?string
    {
        $disk = $this->filesystem->disk(self::PUBLIC_DISK);
        $currentPath = $existing?->cover_image_path;

        if ($dto->coverImage !== null) {
            $storedPath = $disk->putFile(self::COVER_DIRECTORY, $dto->coverImage);

            if ($currentPath && $currentPath !== $storedPath && ! str_starts_with($currentPath, 'http')) {
                $disk->delete($currentPath);
            }

            return is_string($storedPath) ? $storedPath : $currentPath;
        }

        if ($dto->removeCoverImage) {
            if ($currentPath && ! str_starts_with($currentPath, 'http')) {
                $disk->delete($currentPath);
            }

            return null;
        }

        return $currentPath;
    }
}

