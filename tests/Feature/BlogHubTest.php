<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\DTOs\Blog\PublicBlogFilterDTO;
use App\DTOs\Blog\SaveBlogCategoryDTO;
use App\DTOs\Blog\SaveBlogPostDTO;
use App\Enums\BlogCtaType;
use App\Enums\BlogPostStatus;
use App\Enums\BlogPostType;
use App\Http\Requests\Blog\ListPublicBlogRequest;
use App\Http\Requests\Blog\SaveBlogPostRequest;
use App\Models\BlogCategory;
use App\Models\BlogPost;
use App\Models\BlogTag;
use App\Models\Game;
use App\Models\User;
use App\Repositories\Contracts\BlogRepositoryInterface;
use App\Repositories\Contracts\GameRepositoryInterface;
use App\Repositories\Contracts\TournamentRepositoryInterface;
use App\Services\BlogService;
use Illuminate\Contracts\Filesystem\Factory as FilesystemFactory;
use Illuminate\Database\Eloquent\Collection as EloquentCollection;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\Validator;
use Inertia\Testing\AssertableInertia as Assert;
use Mockery;
use Tests\TestCase;

class BlogHubTest extends TestCase
{
    public function test_guests_are_redirected_from_admin_blog_routes(): void
    {
        $this->get('/admin/blog')->assertRedirect('/login');
        $this->get('/admin/blog/create')->assertRedirect('/login');
        $this->get('/admin/blog/categories')->assertRedirect('/login');
        $this->post('/admin/blog', [])->assertRedirect('/login');
    }

    public function test_save_blog_post_dto_sanitizes_html_computes_read_time_and_parses_tags(): void
    {
        $dto = SaveBlogPostDTO::fromArray([
            'title'       => 'BGMI 3.6 Update Meta Changes',
            'slug'        => '',
            'post_type'   => BlogPostType::PatchNotes->value,
            'cta_type'    => BlogCtaType::Tournaments->value,
            'status'      => BlogPostStatus::Published->value,
            'is_featured' => true,
            'tags_input'  => 'BGMI, Patch Notes, bgmi, Scrim Guides',
            'content'     => '<h2>Erangel Updates</h2><p>Drop timings changed.<script>alert("xss")</script></p>',
        ]);

        $this->assertSame('bgmi-36-update-meta-changes', $dto->slug);
        $this->assertStringNotContainsString('<script>', $dto->content);
        $this->assertStringContainsString('<h2>Erangel Updates</h2>', $dto->content);
        $this->assertSame('Erangel UpdatesDrop timings changed.', strip_tags($dto->content));
        $this->assertNotNull($dto->excerpt);
        $this->assertGreaterThanOrEqual(1, $dto->readTimeMinutes);
        $this->assertSame(['BGMI', 'Patch Notes', 'bgmi', 'Scrim Guides'], $dto->tags);
        $this->assertTrue($dto->isFeatured);
    }

    public function test_save_blog_post_and_public_filter_requests_validate_inputs(): void
    {
        $postRules = (new SaveBlogPostRequest())->rules();
        $invalidPost = Validator::make([
            'title'     => 'Ok',
            'slug'      => 'INVALID SLUG!',
            'post_type' => 'bogus',
            'cta_type'  => 'bogus',
            'status'    => 'bogus',
            'content'   => '',
        ], [
            'title'     => $postRules['title'],
            'slug'      => ['required', 'string', 'regex:/^[a-z0-9]+(?:-[a-z0-9]+)*$/'],
            'post_type' => $postRules['post_type'],
            'cta_type'  => $postRules['cta_type'],
            'status'    => $postRules['status'],
            'content'   => $postRules['content'],
        ]);

        $this->assertTrue($invalidPost->fails());
        $this->assertArrayHasKey('title', $invalidPost->errors()->toArray());
        $this->assertArrayHasKey('slug', $invalidPost->errors()->toArray());
        $this->assertArrayHasKey('post_type', $invalidPost->errors()->toArray());

        $publicRules = (new ListPublicBlogRequest())->rules();
        $validPublic = Validator::make(['type' => 'playbook', 'search' => 'BGMI'], $publicRules);
        $this->assertFalse($validPublic->fails());

        $invalidPublic = Validator::make(['type' => 'unknown'], $publicRules);
        $this->assertTrue($invalidPublic->fails());

        $filterDto = PublicBlogFilterDTO::fromArray(['type' => 'guide', 'search' => ' Erangel '], categorySlug: 'bgmi');
        $this->assertSame('guide', $filterDto->postType);
        $this->assertSame('Erangel', $filterDto->search);
        $this->assertSame('bgmi', $filterDto->categorySlug);

        $catDto = SaveBlogCategoryDTO::fromArray(['name' => 'Organizer Playbooks']);
        $this->assertSame('organizer-playbooks', $catDto->slug);
    }

    public function test_blog_service_increments_views_and_builds_json_ld_and_cta_widgets(): void
    {
        $category = new BlogCategory(['name' => 'Patch Notes', 'slug' => 'patch-notes']);
        $category->id = 2;

        $game = new Game(['name' => 'BGMI', 'slug' => 'bgmi']);
        $game->id = 5;

        $author = new User(['name' => 'TournaX Editorial']);
        $author->id = 1;

        $post = new BlogPost([
            'game_id'           => 5,
            'title'             => 'BGMI 3.6 Update Meta Changes',
            'slug'              => 'bgmi-3-6-update-meta-changes',
            'post_type'         => BlogPostType::PatchNotes->value,
            'cta_type'          => BlogCtaType::Tournaments->value,
            'excerpt'           => 'Competitive rotation updates for BGMI 3.6.',
            'content'           => '<p>Competitive guide content.</p>',
            'status'            => BlogPostStatus::Published->value,
            'views_count'       => 14,
            'read_time_minutes' => 4,
            'published_at'      => now(),
        ]);
        $post->id = 99;
        $post->setRelation('category', $category);
        $post->setRelation('game', $game);
        $post->setRelation('author', $author);
        $post->setRelation('tags', new EloquentCollection([
            new BlogTag(['name' => 'BGMI', 'slug' => 'bgmi']),
        ]));

        $blogRepo = Mockery::mock(BlogRepositoryInterface::class);
        $blogRepo->shouldReceive('findPublishedBySlug')
            ->once()
            ->with('bgmi-3-6-update-meta-changes')
            ->andReturn($post);
        $blogRepo->shouldReceive('incrementViews')
            ->once()
            ->with($post)
            ->andReturnUsing(static function (BlogPost $p): void {
                $p->views_count = (int) $p->views_count + 1;
            });
        $blogRepo->shouldReceive('getRelatedPublished')
            ->once()
            ->with($post, 3)
            ->andReturn(new EloquentCollection());

        $tournamentRepo = Mockery::mock(TournamentRepositoryInterface::class);
        $tournamentRepo->shouldReceive('paginatePublicShowcase')
            ->twice()
            ->andReturn(new LengthAwarePaginator([], 0, 3));

        $gameRepo = Mockery::mock(GameRepositoryInterface::class);

        $service = new BlogService($blogRepo, $gameRepo, $tournamentRepo, app(FilesystemFactory::class));
        $data = $service->getPublicArticleData('bgmi-3-6-update-meta-changes', true);

        $this->assertSame(15, $data['post']->views_count);
        $this->assertSame('tournaments', $data['ctaWidget']['type']);
        $this->assertSame('Join Upcoming BGMI Tournaments on TournaX', $data['ctaWidget']['title']);
        $this->assertSame('NewsArticle', $data['seo']['schema']['@type']);
        $this->assertSame('BGMI', $data['seo']['schema']['keywords']);
    }

    public function test_public_blog_index_and_show_render_seo_schema_and_deduplicate_session_views(): void
    {
        $category = new BlogCategory(['name' => 'BGMI', 'slug' => 'bgmi']);
        $category->id = 1;
        $category->published_posts_count = 1;

        $game = new Game(['name' => 'BGMI', 'slug' => 'bgmi']);
        $game->id = 3;

        $post = new BlogPost([
            'title'             => 'How to Host a BGMI Custom Room Tournament',
            'slug'              => 'how-to-host-bgmi-custom-room-tournament',
            'post_type'         => BlogPostType::Playbook->value,
            'cta_type'          => BlogCtaType::OrganizerSignup->value,
            'excerpt'           => 'Host custom BGMI rooms on TournaX.',
            'content'           => '<h2>Step 1</h2><p>Open registration links.</p>',
            'status'            => BlogPostStatus::Published->value,
            'views_count'       => 40,
            'read_time_minutes' => 5,
            'published_at'      => now(),
        ]);
        $post->id = 12;
        $post->setRelation('category', $category);
        $post->setRelation('game', $game);
        $post->setRelation('author', new User(['name' => 'Admin']));
        $post->setRelation('tags', new EloquentCollection([
            new BlogTag(['name' => 'Guides', 'slug' => 'guides']),
        ]));

        $blogRepo = Mockery::mock(BlogRepositoryInterface::class);
        $blogRepo->shouldReceive('paginatePublishedFiltered')
            ->once()
            ->andReturn(new LengthAwarePaginator([$post], 1, 9));
        $blogRepo->shouldReceive('getFeaturedPublished')
            ->once()
            ->andReturn(new EloquentCollection([$post]));
        $blogRepo->shouldReceive('allCategoriesWithPublishedCount')
            ->once()
            ->andReturn(new EloquentCollection([$category]));
        $blogRepo->shouldReceive('allTagsWithPublishedCount')
            ->once()
            ->andReturn(new EloquentCollection());

        $blogRepo->shouldReceive('findPublishedBySlug')
            ->twice()
            ->with('how-to-host-bgmi-custom-room-tournament')
            ->andReturn($post);
        // Must increment ONLY ONCE for the two sequential requests in the same session
        $blogRepo->shouldReceive('incrementViews')
            ->once()
            ->with($post)
            ->andReturnUsing(static function (BlogPost $p): void {
                $p->views_count = (int) $p->views_count + 1;
            });
        $blogRepo->shouldReceive('getRelatedPublished')
            ->twice()
            ->andReturn(new EloquentCollection());

        $this->app->instance(BlogRepositoryInterface::class, $blogRepo);

        $this->get('/blog')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Blog/Index')
                ->has('posts.data', 1)
                ->has('categories.data', 1)
                ->where('posts.data.0.views_count', 40)
            );

        $firstShow = $this->get('/blog/how-to-host-bgmi-custom-room-tournament');
        $firstShow->assertOk()
            ->assertSee('application/ld+json', false)
            ->assertSee('Article', false)
            ->assertInertia(fn (Assert $page) => $page
                ->component('Blog/Show')
                ->where('post.views_count', 41)
                ->where('ctaWidget.type', 'organizer_signup')
                ->where('ctaWidget.buttonUrl', '/portal/register?role=organizer')
            );

        // Second request in same session should NOT call incrementViews again
        $this->get('/blog/how-to-host-bgmi-custom-room-tournament')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->where('post.views_count', 41)
            );
    }
}
