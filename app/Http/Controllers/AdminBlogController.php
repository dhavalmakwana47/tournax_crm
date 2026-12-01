<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\DTOs\Blog\SaveBlogCategoryDTO;
use App\DTOs\Blog\SaveBlogPostDTO;
use App\Http\Requests\Blog\SaveBlogCategoryRequest;
use App\Http\Requests\Blog\SaveBlogPostRequest;
use App\Models\BlogPost;
use App\Services\BlogService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

class AdminBlogController extends Controller
{
    public function __construct(
        private readonly BlogService $blogService,
    ) {}

    public function index(): View
    {
        return view('blog.index', [
            'stats' => $this->blogService->getAdminStats(),
        ]);
    }

    public function datatable(): JsonResponse
    {
        $query = $this->blogService->datatableQuery();

        return datatables()->eloquent($query)
            ->addColumn('category_name', static fn (BlogPost $post): string => $post->category?->name ?? 'Uncategorized')
            ->addColumn('game_name', static fn (BlogPost $post): string => $post->game?->name ?? 'General')
            ->addColumn('author_name', static fn (BlogPost $post): string => $post->author?->name ?? 'Editorial')
            ->addColumn('post_type_label', static fn (BlogPost $post): string => $post->post_type?->shortLabel() ?? 'News')
            ->addColumn('status_value', static fn (BlogPost $post): string => $post->status?->value ?? (string) $post->status)
            ->editColumn('published_at', static fn (BlogPost $post): ?string => $post->published_at?->toIso8601String())
            ->addColumn('actions', static fn (BlogPost $post): int => $post->id)
            ->toJson();
    }

    public function create(): View
    {
        return view('blog.form', array_merge(
            $this->blogService->getAdminFormOptions(),
            ['post' => null],
        ));
    }

    public function store(SaveBlogPostRequest $request): RedirectResponse
    {
        $dto = SaveBlogPostDTO::fromArray(
            $request->validated(),
            $request->file('cover_image'),
        );

        $post = $this->blogService->createPost($dto, (int) $request->user()->id);

        return redirect()
            ->route('admin.blog.index')
            ->with('success', "Article '{$post->title}' saved successfully!");
    }

    public function edit(int $blog): View
    {
        return view('blog.form', array_merge(
            $this->blogService->getAdminFormOptions(),
            ['post' => $this->blogService->getPostForAdminEdit($blog)],
        ));
    }

    public function update(SaveBlogPostRequest $request, int $blog): RedirectResponse
    {
        $dto = SaveBlogPostDTO::fromArray(
            $request->validated(),
            $request->file('cover_image'),
        );

        $post = $this->blogService->updatePost($blog, $dto);

        return redirect()
            ->route('admin.blog.edit', $post->id)
            ->with('success', "Article '{$post->title}' updated successfully!");
    }

    public function destroy(int $blog): JsonResponse|RedirectResponse
    {
        $this->blogService->deletePost($blog);

        if (request()->expectsJson()) {
            return response()->json([
                'success' => true,
                'message' => 'Article deleted successfully.',
            ]);
        }

        return redirect()
            ->route('admin.blog.index')
            ->with('success', 'Article deleted successfully.');
    }

    public function categories(): View
    {
        return view('blog.categories', [
            'categories' => $this->blogService->getCategoriesForAdmin(),
        ]);
    }

    public function storeCategory(SaveBlogCategoryRequest $request): RedirectResponse
    {
        $category = $this->blogService->createCategory(
            SaveBlogCategoryDTO::fromArray($request->validated()),
        );

        return redirect()
            ->route('admin.blog.categories')
            ->with('success', "Category '{$category->name}' created.");
    }

    public function updateCategory(SaveBlogCategoryRequest $request, int $category): RedirectResponse
    {
        $updated = $this->blogService->updateCategory(
            $category,
            SaveBlogCategoryDTO::fromArray($request->validated()),
        );

        return redirect()
            ->route('admin.blog.categories')
            ->with('success', "Category '{$updated->name}' updated.");
    }

    public function destroyCategory(int $category): RedirectResponse
    {
        $this->blogService->deleteCategory($category);

        return redirect()
            ->route('admin.blog.categories')
            ->with('success', 'Category deleted.');
    }
}

