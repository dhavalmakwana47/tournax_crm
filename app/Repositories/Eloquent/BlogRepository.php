<?php

declare(strict_types=1);

namespace App\Repositories\Eloquent;

use App\DTOs\Blog\PublicBlogFilterDTO;
use App\DTOs\Blog\SaveBlogCategoryDTO;
use App\DTOs\Blog\SaveBlogPostDTO;
use App\Enums\BlogPostStatus;
use App\Models\BlogCategory;
use App\Models\BlogPost;
use App\Models\BlogTag;
use App\Repositories\Contracts\BlogRepositoryInterface;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class BlogRepository implements BlogRepositoryInterface
{
    public function datatableQuery(): Builder
    {
        return BlogPost::query()
            ->with(['category:id,name,slug', 'game:id,name', 'author:id,name'])
            ->select('blog_posts.*');
    }

    public function adminStats(): array
    {
        $totals = BlogPost::query()
            ->selectRaw("
                COUNT(*) as total_posts,
                SUM(CASE WHEN status = ? THEN 1 ELSE 0 END) as published_posts,
                SUM(CASE WHEN status = ? THEN 1 ELSE 0 END) as draft_posts,
                COALESCE(SUM(views_count), 0) as total_views
            ", [BlogPostStatus::Published->value, BlogPostStatus::Draft->value])
            ->toBase()
            ->first();

        $topPost = BlogPost::query()
            ->orderByDesc('views_count')
            ->first(['title', 'views_count']);

        return [
            'totalPosts'     => (int) ($totals->total_posts ?? 0),
            'publishedPosts' => (int) ($totals->published_posts ?? 0),
            'draftPosts'     => (int) ($totals->draft_posts ?? 0),
            'totalViews'     => (int) ($totals->total_views ?? 0),
            'topPostTitle'   => $topPost?->title,
            'topPostViews'   => (int) ($topPost?->views_count ?? 0),
        ];
    }

    public function findPostByIdOrFail(int $id): BlogPost
    {
        return BlogPost::with(['category', 'game', 'author:id,name', 'tags'])->findOrFail($id);
    }

    public function createPost(SaveBlogPostDTO $dto, int $authorId, ?string $coverImagePath): BlogPost
    {
        return DB::transaction(function () use ($dto, $authorId, $coverImagePath): BlogPost {
            $post = BlogPost::create([
                'blog_category_id'  => $dto->blogCategoryId,
                'game_id'           => $dto->gameId,
                'author_id'         => $authorId,
                'title'             => $dto->title,
                'slug'              => $dto->slug,
                'post_type'         => $dto->postType->value,
                'excerpt'           => $dto->excerpt,
                'content'           => $dto->content,
                'cover_image_path'  => $coverImagePath,
                'cta_type'          => $dto->ctaType->value,
                'cta_label'         => $dto->ctaLabel,
                'cta_url'           => $dto->ctaUrl,
                'meta_title'        => $dto->metaTitle,
                'meta_description'  => $dto->metaDescription,
                'status'            => $dto->status->value,
                'is_featured'       => $dto->isFeatured,
                'read_time_minutes' => $dto->readTimeMinutes,
                'published_at'      => $dto->publishedAt,
            ]);

            $this->syncTags($post, $dto->tags);

            return $post->load(['category', 'game', 'author:id,name', 'tags']);
        });
    }

    public function updatePost(BlogPost $post, SaveBlogPostDTO $dto, ?string $coverImagePath): BlogPost
    {
        return DB::transaction(function () use ($post, $dto, $coverImagePath): BlogPost {
            $post->update([
                'blog_category_id'  => $dto->blogCategoryId,
                'game_id'           => $dto->gameId,
                'title'             => $dto->title,
                'slug'              => $dto->slug,
                'post_type'         => $dto->postType->value,
                'excerpt'           => $dto->excerpt,
                'content'           => $dto->content,
                'cover_image_path'  => $coverImagePath,
                'cta_type'          => $dto->ctaType->value,
                'cta_label'         => $dto->ctaLabel,
                'cta_url'           => $dto->ctaUrl,
                'meta_title'        => $dto->metaTitle,
                'meta_description'  => $dto->metaDescription,
                'status'            => $dto->status->value,
                'is_featured'       => $dto->isFeatured,
                'read_time_minutes' => $dto->readTimeMinutes,
                'published_at'      => $dto->publishedAt,
            ]);

            $this->syncTags($post, $dto->tags);

            return $post->fresh(['category', 'game', 'author:id,name', 'tags']);
        });
    }

    public function deletePost(BlogPost $post): void
    {
        $post->delete();
    }

    public function incrementViews(BlogPost $post): void
    {
        BlogPost::whereKey($post->id)->increment('views_count');
        $post->views_count = (int) $post->views_count + 1;
    }

    public function paginatePublishedFiltered(PublicBlogFilterDTO $filters): LengthAwarePaginator
    {
        return BlogPost::query()
            ->published()
            ->with(['category:id,name,slug', 'game:id,name,slug', 'author:id,name', 'tags:id,name,slug'])
            ->when(
                $filters->categorySlug !== null,
                fn (Builder $q) => $q->whereHas('category', fn (Builder $c) => $c->where('slug', $filters->categorySlug)),
            )
            ->when(
                $filters->tagSlug !== null,
                fn (Builder $q) => $q->whereHas('tags', fn (Builder $t) => $t->where('slug', $filters->tagSlug)),
            )
            ->when($filters->postType !== null, fn (Builder $q) => $q->where('post_type', $filters->postType))
            ->when($filters->search !== null, function (Builder $q) use ($filters): void {
                $term = '%' . $filters->search . '%';
                $q->where(function (Builder $inner) use ($term): void {
                    $inner->where('title', 'like', $term)
                        ->orWhere('excerpt', 'like', $term)
                        ->orWhereHas('category', fn (Builder $c) => $c->where('name', 'like', $term))
                        ->orWhereHas('game', fn (Builder $g) => $g->where('name', 'like', $term))
                        ->orWhereHas('tags', fn (Builder $t) => $t->where('name', 'like', $term));
                });
            })
            ->orderByDesc('is_featured')
            ->orderByDesc('published_at')
            ->latest('id')
            ->paginate($filters->perPage)
            ->withQueryString();
    }

    public function getFeaturedPublished(int $limit = 3): Collection
    {
        return BlogPost::query()
            ->published()
            ->with(['category:id,name,slug', 'game:id,name,slug', 'author:id,name', 'tags:id,name,slug'])
            ->orderByDesc('is_featured')
            ->orderByDesc('views_count')
            ->orderByDesc('published_at')
            ->limit($limit)
            ->get();
    }

    public function findPublishedBySlug(string $slug): BlogPost
    {
        return BlogPost::query()
            ->published()
            ->with(['category', 'game', 'author:id,name', 'tags'])
            ->where('slug', $slug)
            ->firstOrFail();
    }

    public function getRelatedPublished(BlogPost $post, int $limit = 3): Collection
    {
        return BlogPost::query()
            ->published()
            ->with(['category:id,name,slug', 'game:id,name,slug', 'author:id,name'])
            ->whereKeyNot($post->id)
            ->when(
                $post->blog_category_id !== null || $post->game_id !== null,
                function (Builder $q) use ($post): void {
                    $q->orderByRaw(
                        'CASE WHEN blog_category_id = ? THEN 0 WHEN game_id = ? THEN 1 ELSE 2 END',
                        [(int) ($post->blog_category_id ?? 0), (int) ($post->game_id ?? 0)],
                    );
                },
            )
            ->orderByDesc('published_at')
            ->limit($limit)
            ->get();
    }

    public function allCategories(): Collection
    {
        return BlogCategory::query()
            ->withCount('posts')
            ->orderBy('sort_order')
            ->orderBy('name')
            ->get();
    }

    public function allCategoriesWithPublishedCount(): Collection
    {
        return BlogCategory::query()
            ->withCount(['posts as published_posts_count' => fn (Builder $q) => $q->published()])
            ->orderBy('sort_order')
            ->orderBy('name')
            ->get();
    }

    public function findCategoryByIdOrFail(int $id): BlogCategory
    {
        return BlogCategory::findOrFail($id);
    }

    public function findCategoryBySlugOrFail(string $slug): BlogCategory
    {
        return BlogCategory::where('slug', $slug)->firstOrFail();
    }

    public function createCategory(SaveBlogCategoryDTO $dto): BlogCategory
    {
        return BlogCategory::create([
            'name'        => $dto->name,
            'slug'        => $dto->slug,
            'description' => $dto->description,
            'sort_order'  => $dto->sortOrder,
        ]);
    }

    public function updateCategory(BlogCategory $category, SaveBlogCategoryDTO $dto): BlogCategory
    {
        $category->update([
            'name'        => $dto->name,
            'slug'        => $dto->slug,
            'description' => $dto->description,
            'sort_order'  => $dto->sortOrder,
        ]);

        return $category->fresh();
    }

    public function deleteCategory(BlogCategory $category): void
    {
        $category->delete();
    }

    public function allTagsWithPublishedCount(): Collection
    {
        return BlogTag::query()
            ->withCount(['posts as published_posts_count' => fn (Builder $q) => $q->published()])
            ->having('published_posts_count', '>', 0)
            ->orderByDesc('published_posts_count')
            ->orderBy('name')
            ->limit(20)
            ->get();
    }

    public function findTagBySlugOrFail(string $slug): BlogTag
    {
        return BlogTag::where('slug', $slug)->firstOrFail();
    }

    public function getPublishedForSitemap(): Collection
    {
        return BlogPost::query()
            ->published()
            ->select(['id', 'slug', 'published_at', 'updated_at'])
            ->orderByDesc('published_at')
            ->get();
    }

    /**
     * @param array<int, string> $tagNames
     */
    private function syncTags(BlogPost $post, array $tagNames): void
    {
        if ($tagNames === []) {
            $post->tags()->sync([]);

            return;
        }

        $tagIds = [];
        foreach ($tagNames as $name) {
            $slug = Str::slug($name);
            if ($slug === '') {
                continue;
            }

            $tag = BlogTag::firstOrCreate(
                ['slug' => $slug],
                ['name' => $name],
            );

            $tagIds[] = $tag->id;
        }

        $post->tags()->sync($tagIds);
    }
}

