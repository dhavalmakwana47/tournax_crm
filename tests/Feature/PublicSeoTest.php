<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Actions\Tournament\GetTournamentLeaderboardsAction;
use App\Actions\Tournament\GetTournamentPlayerLeaderboardsAction;
use App\Enums\TournamentMode;
use App\Enums\TournamentStatus;
use App\Enums\TournamentType;
use App\Models\BlogCategory;
use App\Models\BlogPost;
use App\Models\BlogTag;
use App\Models\Game;
use App\Models\ScrimSeries;
use App\Models\Tournament;
use App\Models\User;
use App\Repositories\Contracts\BlogRepositoryInterface;
use App\Repositories\Contracts\GameRepositoryInterface;
use App\Repositories\Contracts\PlayerStatsRepositoryInterface;
use App\Repositories\Contracts\ScrimRepositoryInterface;
use App\Repositories\Contracts\SubscriptionPlanRepositoryInterface;
use App\Repositories\Contracts\TournamentPollRepositoryInterface;
use App\Repositories\Contracts\TournamentRepositoryInterface;
use Illuminate\Database\Eloquent\Collection as EloquentCollection;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Carbon;
use Mockery;
use Tests\TestCase;

class PublicSeoTest extends TestCase
{
    public function test_public_marketing_pages_render_server_side_seo_tags(): void
    {
        $planRepo = Mockery::mock(SubscriptionPlanRepositoryInterface::class);
        $planRepo->shouldReceive('all')->once()->andReturn(new EloquentCollection());
        $this->app->instance(SubscriptionPlanRepositoryInterface::class, $planRepo);

        $tournamentRepo = Mockery::mock(TournamentRepositoryInterface::class);
        $tournamentRepo->shouldReceive('getRecentPublicShowcase')
            ->once()
            ->andReturn(new EloquentCollection());
        $this->app->instance(TournamentRepositoryInterface::class, $tournamentRepo);

        $scrimRepo = Mockery::mock(ScrimRepositoryInterface::class);
        $scrimRepo->shouldReceive('getRecentPublicShowcase')
            ->once()
            ->andReturn(new EloquentCollection());
        $this->app->instance(ScrimRepositoryInterface::class, $scrimRepo);

        $this->get('/')
            ->assertOk()
            ->assertSee('https://www.googletagmanager.com/gtm.js?id=GTM-T2375C5W', false)
            ->assertSee('TournaX — BGMI &amp; Free Fire Esports Tournament &amp; Scrims Platform', false)
            ->assertSee('<meta name="description"', false)
            ->assertSee('<link rel="canonical"', false)
            ->assertSee('application/ld+json', false)
            ->assertSee('SoftwareApplication', false);

        $this->get('/pricing')
            ->assertOk()
            ->assertSee('Esports Tournament Platform Pricing &amp; Organizer Plans (INR)', false)
            ->assertSee('<meta name="description"', false)
            ->assertSee('/pricing', false);

        $this->get('/faq')
            ->assertOk()
            ->assertSee('FAQPage', false)
            ->assertSee('<meta name="description"', false);

        $this->get('/download-beta')
            ->assertOk()
            ->assertSee('MobileApplication', false)
            ->assertSee('<meta name="description"', false);

        $this->get('/contact')
            ->assertOk()
            ->assertSee('ContactPage', false)
            ->assertSee('<meta name="description"', false);

        $this->get('/features')
            ->assertOk()
            ->assertSee('TournaX Features — Everything for Esports Organizers &amp; Players', false)
            ->assertSee('<meta name="description"', false)
            ->assertSee('/features', false);

        $this->get('/privacy-policy')
            ->assertOk()
            ->assertSee('https://www.googletagmanager.com/gtm.js?id=GTM-T2375C5W', false)
            ->assertSee('<meta name="description"', false);

        $this->get('/portal/login')
            ->assertOk()
            ->assertDontSee('GTM-T2375C5W', false);
    }

    public function test_tournaments_index_and_by_game_slug_render_keyword_seo(): void
    {
        $bgmi = new Game(['name' => 'BGMI', 'slug' => 'bgmi', 'is_active' => true]);
        $bgmi->id = 1;

        $gameRepo = Mockery::mock(GameRepositoryInterface::class);
        $gameRepo->shouldReceive('allActive')->twice()->andReturn(new EloquentCollection([$bgmi]));
        $gameRepo->shouldReceive('findActiveBySlug')->once()->with('bgmi')->andReturn($bgmi);
        $this->app->instance(GameRepositoryInterface::class, $gameRepo);

        $paginator = new LengthAwarePaginator([], 0, 12);
        $counts = ['published' => 0, 'live' => 0, 'completed' => 0, 'all' => 0];

        $tournamentRepo = Mockery::mock(TournamentRepositoryInterface::class);
        $tournamentRepo->shouldReceive('paginatePublicShowcase')->twice()->andReturn($paginator);
        $tournamentRepo->shouldReceive('countPublicByStatus')->twice()->andReturn($counts);
        $this->app->instance(TournamentRepositoryInterface::class, $tournamentRepo);

        $this->get('/tournaments')
            ->assertOk()
            ->assertSee('BGMI &amp; Free Fire Tournaments, Scrims &amp; Live Brackets — TournaX', false)
            ->assertSee('<meta name="description"', false);

        $this->get('/tournaments/game/bgmi')
            ->assertOk()
            ->assertSee('BGMI Tournaments, Scrims &amp; Live Standings — TournaX', false)
            ->assertSee('/tournaments/game/bgmi', false);
    }

    public function test_tournament_detail_renders_sports_event_schema_and_og_tags(): void
    {
        $game = new Game(['name' => 'BGMI', 'slug' => 'bgmi']);
        $game->id = 1;

        $creator = new User(['name' => 'Alpha Org']);
        $creator->id = 5;
        $creator->setRelation('organization', null);

        $tournament = new Tournament([
            'name'            => 'BGMI Autumn Cup',
            'slug'            => 'bgmi-autumn-cup',
            'description'     => '16 squad custom room battle royale championship.',
            'mode'            => TournamentMode::Squad,
            'tournament_type' => TournamentType::BattleRoyale,
            'status'          => TournamentStatus::Published,
            'max_teams'       => 64,
            'start_date'      => Carbon::parse('2026-12-20 18:00:00'),
        ]);
        $tournament->id = 77;
        $tournament->setRelation('game', $game);
        $tournament->setRelation('creator', $creator);
        $tournament->setRelation('settings', null);
        $tournament->setRelation('stages', new EloquentCollection());
        $tournament->setRelation('tournamentTeams', new EloquentCollection());
        $tournament->setRelation('awards', new EloquentCollection());

        $tournamentRepo = Mockery::mock(TournamentRepositoryInterface::class);
        $tournamentRepo->shouldReceive('findPublicShowcaseBySlug')
            ->once()
            ->with('bgmi-autumn-cup', Mockery::any())
            ->andReturn($tournament);
        $this->app->instance(TournamentRepositoryInterface::class, $tournamentRepo);

        $lbAction = Mockery::mock(GetTournamentLeaderboardsAction::class);
        $lbAction->shouldReceive('handle')->once()->with($tournament)->andReturn([]);
        $this->app->instance(GetTournamentLeaderboardsAction::class, $lbAction);

        $playerLbAction = Mockery::mock(GetTournamentPlayerLeaderboardsAction::class);
        $playerLbAction->shouldReceive('handle')->once()->with($tournament)->andReturn(['tournament' => [], 'stages' => [], 'rounds' => [], 'groups' => [], 'matches' => []]);
        $this->app->instance(GetTournamentPlayerLeaderboardsAction::class, $playerLbAction);

        $pollRepo = Mockery::mock(TournamentPollRepositoryInterface::class);
        $pollRepo->shouldReceive('listByTournament')->once()->with(77)->andReturn(new \Illuminate\Support\Collection());
        $pollRepo->shouldReceive('getVoterChoiceMap')->once()->with([], Mockery::type('string'))->andReturn([]);
        $this->app->instance(TournamentPollRepositoryInterface::class, $pollRepo);

        $this->get('/tournaments/bgmi-autumn-cup')
            ->assertOk()
            ->assertSee('BGMI Autumn Cup — BGMI Squad Tournament &amp; Standings | TournaX', false)
            ->assertSee('SportsEvent', false)
            ->assertSee('16 squad custom room battle royale championship.', false);
    }

    public function test_sitemap_xml_contains_static_games_tournaments_and_blog_urls(): void
    {
        $game = new Game(['name' => 'BGMI', 'slug' => 'bgmi', 'is_active' => true]);
        $game->id = 1;
        $game->updated_at = Carbon::parse('2026-12-09 10:00:00');

        $gameRepo = Mockery::mock(GameRepositoryInterface::class);
        $gameRepo->shouldReceive('allActive')->once()->andReturn(new EloquentCollection([$game]));
        $this->app->instance(GameRepositoryInterface::class, $gameRepo);

        $tournament = new Tournament(['slug' => 'bgmi-pro-cup', 'status' => TournamentStatus::Live]);
        $tournament->id = 20;
        $tournament->updated_at = Carbon::parse('2026-12-10 10:00:00');

        $tournamentRepo = Mockery::mock(TournamentRepositoryInterface::class);
        $tournamentRepo->shouldReceive('getPublicForSitemap')->once()->andReturn(new EloquentCollection([$tournament]));
        $this->app->instance(TournamentRepositoryInterface::class, $tournamentRepo);

        $post = new BlogPost(['slug' => 'bgmi-scrims-guide', 'published_at' => Carbon::parse('2026-12-08 10:00:00')]);
        $post->id = 9;
        $post->updated_at = Carbon::parse('2026-12-09 10:00:00');

        $category = new BlogCategory(['slug' => 'guides', 'name' => 'Guides']);
        $tag = new BlogTag(['slug' => 'bgmi', 'name' => 'BGMI']);

        $blogRepo = Mockery::mock(BlogRepositoryInterface::class);
        $blogRepo->shouldReceive('getPublishedForSitemap')->once()->andReturn(new EloquentCollection([$post]));
        $blogRepo->shouldReceive('allCategoriesWithPublishedCount')->once()->andReturn(new EloquentCollection([$category]));
        $blogRepo->shouldReceive('allTagsWithPublishedCount')->once()->andReturn(new EloquentCollection([$tag]));
        $this->app->instance(BlogRepositoryInterface::class, $blogRepo);

        $playerUser = new User(['username' => 'aarav_igl']);
        $playerUser->id = 77;
        $playerUser->updated_at = Carbon::parse('2026-12-10 12:00:00');
        $playerStatsRepo = Mockery::mock(PlayerStatsRepositoryInterface::class);
        $playerStatsRepo->shouldReceive('getPublicPlayerResumesForSitemap')->once()->andReturn(new EloquentCollection([$playerUser]));
        $this->app->instance(PlayerStatsRepositoryInterface::class, $playerStatsRepo);

        $scrim = new ScrimSeries(['slug' => 'daily-bgmi-scrims']);
        $scrim->id = 45;
        $scrim->updated_at = Carbon::parse('2026-12-17 10:00:00');
        $scrimRepo = Mockery::mock(ScrimRepositoryInterface::class);
        $scrimRepo->shouldReceive('getPublicForSitemap')->once()->andReturn(new EloquentCollection([$scrim]));
        $this->app->instance(ScrimRepositoryInterface::class, $scrimRepo);

        $response = $this->get('/sitemap.xml');

        $response->assertOk()
            ->assertHeader('Content-Type', 'application/xml; charset=UTF-8')
            ->assertSee('<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">', false)
            ->assertSee('/tournaments/game/bgmi</loc>', false)
            ->assertSee('/tournaments/bgmi-pro-cup</loc>', false)
            ->assertSee('/scrims/daily-bgmi-scrims</loc>', false)
            ->assertSee('/blog/bgmi-scrims-guide</loc>', false)
            ->assertSee('/blog/category/guides</loc>', false)
            ->assertSee('/blog/tag/bgmi</loc>', false)
            ->assertSee('/players/aarav_igl</loc>', false);
    }

    public function test_robots_txt_disallows_private_routes_and_exposes_sitemap(): void
    {
        $response = $this->get('/robots.txt');

        $response->assertOk()
            ->assertHeader('Content-Type', 'text/plain; charset=UTF-8')
            ->assertSee('Disallow: /organizer/', false)
            ->assertSee('Disallow: /obs/', false)
            ->assertSee('Sitemap:', false)
            ->assertSee('/sitemap.xml', false);
    }
}
