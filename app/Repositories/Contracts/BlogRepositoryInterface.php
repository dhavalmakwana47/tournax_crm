<?php

declare(strict_types=1);

namespace App\Repositories\Contracts;

use App\DTOs\Blog\PublicBlogFilterDTO;
use App\DTOs\Blog\SaveBlogCategoryDTO;
use App\DTOs\Blog\SaveBlogPostDTO;
use App\Models\BlogCategory;
use App\Models\BlogPost;
use App\Models\BlogTag;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Pagination\LengthAwarePaginator;

interface BlogRepositoryInterface
{
    public function datatableQuery(): Builder;

    /**
     * @return array{totalPosts: int, publishedPosts: int, draftPosts: int, totalViews: int, topPostTitle: ?string, topPostViews: int}
     */
    public function adminStats(): array;

    public function findPostByIdOrFail(int $id): BlogPost;

    public function createPost(SaveBlogPostDTO $dto, int $authorId, ?string $coverImagePath): BlogPost;

    public function updatePost(BlogPost $post, SaveBlogPostDTO $dto, ?string $coverImagePath): BlogPost;

    public function deletePost(BlogPost $post): void;

    public function incrementViews(BlogPost $post): void;

    public function paginatePublishedFiltered(PublicBlogFilterDTO $filters): LengthAwarePaginator;

    public function getFeaturedPublished(int $limit = 3): Collection;

    public function findPublishedBySlug(string $slug): BlogPost;

    public function getRelatedPublished(BlogPost $post, int $limit = 3): Collection;

    public function allCategories(): Collection;

    public function allCategoriesWithPublishedCount(): Collection;

    public function findCategoryByIdOrFail(int $id): BlogCategory;

    public function findCategoryBySlugOrFail(string $slug): BlogCategory;

    public function createCategory(SaveBlogCategoryDTO $dto): BlogCategory;

    public function updateCategory(BlogCategory $category, SaveBlogCategoryDTO $dto): BlogCategory;

    public function deleteCategory(BlogCategory $category): void;

    public function allTagsWithPublishedCount(): Collection;

    public function findTagBySlugOrFail(string $slug): BlogTag;

    public function getPublishedForSitemap(): Collection;
}

