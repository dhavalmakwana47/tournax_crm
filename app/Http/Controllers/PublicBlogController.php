<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\DTOs\Blog\PublicBlogFilterDTO;
use App\Enums\BlogPostType;
use App\Http\Requests\Blog\ListPublicBlogRequest;
use App\Http\Resources\Blog\BlogCategoryResource;
use App\Http\Resources\Blog\BlogPostResource;
use App\Http\Resources\Blog\BlogTagResource;
use App\Services\BlogService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response as InertiaResponse;

class PublicBlogController extends Controller
{
    private const SESSION_VIEWED_KEY = 'viewed_blog_post_slugs';

    public function __construct(
        private readonly BlogService $blogService,
    ) {}

    public function index(ListPublicBlogRequest $request): InertiaResponse
    {
        return $this->renderListing(
            PublicBlogFilterDTO::fromArray($request->validated()),
        );
    }

    public function category(ListPublicBlogRequest $request, string $slug): InertiaResponse
    {
        return $this->renderListing(
            PublicBlogFilterDTO::fromArray($request->validated(), categorySlug: $slug),
        );
    }

    public function tag(ListPublicBlogRequest $request, string $slug): InertiaResponse
    {
        return $this->renderListing(
            PublicBlogFilterDTO::fromArray($request->validated(), tagSlug: $slug),
        );
    }

    public function show(Request $request, string $slug): InertiaResponse
    {
        $viewedSlugs = array_values((array) $request->session()->get(self::SESSION_VIEWED_KEY, []));
        $shouldCountView = ! in_array($slug, $viewedSlugs, true);

        $data = $this->blogService->getPublicArticleData($slug, $shouldCountView);

        if ($shouldCountView) {
            $viewedSlugs[] = $slug;
            $request->session()->put(self::SESSION_VIEWED_KEY, array_slice($viewedSlugs, -50));
        }

        return Inertia::render('Blog/Show', [
            'post'         => (new BlogPostResource($data['post']))->resolve($request),
            'relatedPosts' => BlogPostResource::collection($data['relatedPosts'])->resolve($request),
            'ctaWidget'    => $data['ctaWidget'],
        ])->with('seo', $data['seo'])->withViewData('seo', $data['seo']);
    }

    public function redirectNewsShow(string $slug): RedirectResponse
    {
        return redirect()->route('blog.show', ['slug' => $slug], 301);
    }

    private function renderListing(PublicBlogFilterDTO $filters): InertiaResponse
    {
        $data = $this->blogService->getPublicListingData($filters);

        return Inertia::render('Blog/Index', [
            'posts'          => BlogPostResource::collection($data['posts']),
            'featuredPosts'  => BlogPostResource::collection($data['featuredPosts']),
            'categories'     => BlogCategoryResource::collection($data['categories']),
            'tags'           => BlogTagResource::collection($data['tags']),
            'activeCategory' => $data['activeCategory'] ? new BlogCategoryResource($data['activeCategory']) : null,
            'activeTag'      => $data['activeTag'] ? new BlogTagResource($data['activeTag']) : null,
            'postTypes'      => array_map(
                static fn (BlogPostType $type): array => [
                    'value' => $type->value,
                    'label' => $type->shortLabel(),
                ],
                BlogPostType::cases(),
            ),
            'filters'        => [
                'search'   => $filters->search ?? '',
                'category' => $filters->categorySlug ?? '',
                'tag'      => $filters->tagSlug ?? '',
                'type'     => $filters->postType ?? '',
            ],
        ])->with('seo', $data['seo'])->withViewData('seo', $data['seo']);
    }
}

