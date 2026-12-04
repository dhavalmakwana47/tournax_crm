<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\DTOs\CreateTournamentDTO;
use App\Enums\RoleEnum;
use App\Enums\TournamentStatus;
use App\Exceptions\PlanQuotaException;
use App\Http\Requests\SubscriptionPlan\StoreSubscriptionPlanRequest;
use App\Http\Requests\SubscriptionPlan\UpdateSubscriptionPlanRequest;
use App\Models\GameMatch;
use App\Models\Group;
use App\Models\Round;
use App\Models\Stage;
use App\Models\SubscriptionFeature;
use App\Models\SubscriptionPlan;
use App\Models\Tournament;
use App\Models\User;
use App\Models\UserSubscription;
use App\Repositories\Contracts\LiveMatchScoreRepositoryInterface;
use App\Repositories\Contracts\PlanQuotaRepositoryInterface;
use App\Repositories\Contracts\PlayerDashboardRepositoryInterface;
use App\Repositories\Contracts\PlayerStatsRepositoryInterface;
use App\Repositories\Contracts\TournamentParticipationRepositoryInterface;
use App\Repositories\Contracts\TournamentRepositoryInterface;
use App\Services\PlanQuotaService;
use App\Services\TournamentService;
use Illuminate\Database\Eloquent\Collection as EloquentCollection;
use Illuminate\Support\Facades\Validator;
use Inertia\Testing\AssertableInertia as Assert;
use Mockery;
use Spatie\Permission\Middleware\RoleMiddleware;
use Tests\TestCase;

class OrganizerPlanQuotaTest extends TestCase
{
    public function test_organizer_without_subscription_defaults_to_free_starter_limits(): void
    {
        $repo = Mockery::mock(PlanQuotaRepositoryInterface::class);
        $repo->shouldReceive('findActiveUserSubscription')->once()->with(15)->andReturnNull();
        $repo->shouldReceive('findPlanBySlug')->once()->with('free-starter')->andReturnNull();
        $repo->shouldReceive('countActiveTournamentsForOrganizer')
            ->once()
            ->with(15, ['draft', 'published', 'live'])
            ->andReturn(1);

        $service = new PlanQuotaService($repo);
        $summary = $service->getOrganizerPlanSummary(15);

        $this->assertSame('free-starter', $summary->planSlug);
        $this->assertSame('Free Starter', $summary->planName);
        $this->assertFalse($summary->isPaid);
        $this->assertSame(2, $summary->maxTournaments);
        $this->assertSame(1, $summary->activeTournamentsCount);
        $this->assertSame(32, $summary->maxTeams);
        $this->assertSame(1, $summary->maxStagesPerTournament);
        $this->assertSame(2, $summary->maxRoundsPerTournament);
        $this->assertFalse($summary->allowAutoGenerate);
        $this->assertFalse($summary->allowBulkSeeding);
        $this->assertFalse($summary->allowCustomPointSystem);
        $this->assertFalse($summary->allowLiveScorer);
        $this->assertFalse($summary->allowWhiteLabelObs);
    }

    public function test_free_organizer_cannot_exceed_max_teams_or_active_tournament_limit(): void
    {
        $quotaRepo = Mockery::mock(PlanQuotaRepositoryInterface::class);
        $quotaRepo->shouldReceive('findActiveUserSubscription')->twice()->with(15)->andReturnNull();
        $quotaRepo->shouldReceive('findPlanBySlug')->twice()->with('free-starter')->andReturnNull();
        $quotaRepo->shouldReceive('countActiveTournamentsForOrganizer')
            ->once()
            ->with(15, ['draft', 'published', 'live'])
            ->andReturn(1);
        $quotaRepo->shouldReceive('countActiveTournamentsForOrganizer')
            ->once()
            ->with(15, ['draft', 'published', 'live'])
            ->andReturn(2);

        $tournamentRepo = Mockery::mock(TournamentRepositoryInterface::class);
        $tournamentRepo->shouldNotReceive('create');

        $service = new TournamentService($tournamentRepo, new PlanQuotaService($quotaRepo));

        $tooManyTeamsDto = CreateTournamentDTO::fromArray([
            'game_id'              => 1,
            'name'                 => 'Mega Qualifier',
            'mode'                 => 'squad',
            'tournament_type'      => 'battle_royale',
            'max_teams'            => 64,
            'max_players_per_team' => 4,
            'start_date'           => '2026-12-10 18:00:00',
            'end_date'             => '2026-12-12 22:00:00',
        ], 15);

        try {
            $service->create($tooManyTeamsDto);
            $this->fail('Expected max_teams PlanQuotaException was not thrown.');
        } catch (PlanQuotaException $e) {
            $this->assertSame('max_teams', $e->getFeatureKey());
        }

        $thirdActiveDto = CreateTournamentDTO::fromArray([
            'game_id'              => 1,
            'name'                 => 'Third Active Scrim',
            'mode'                 => 'squad',
            'tournament_type'      => 'battle_royale',
            'max_teams'            => 16,
            'max_players_per_team' => 4,
            'start_date'           => '2026-12-10 18:00:00',
            'end_date'             => '2026-12-12 22:00:00',
        ], 15);

        try {
            $service->create($thirdActiveDto);
            $this->fail('Expected max_tournaments PlanQuotaException was not thrown.');
        } catch (PlanQuotaException $e) {
            $this->assertSame('max_tournaments', $e->getFeatureKey());
        }
    }

    public function test_free_organizer_cannot_reactivate_completed_tournament_over_limit_but_can_transition_active(): void
    {
        $quotaRepo = Mockery::mock(PlanQuotaRepositoryInterface::class);
        $quotaRepo->shouldReceive('findActiveUserSubscription')->once()->with(15)->andReturnNull();
        $quotaRepo->shouldReceive('findPlanBySlug')->once()->with('free-starter')->andReturnNull();
        $quotaRepo->shouldReceive('countActiveTournamentsForOrganizer')
            ->once()
            ->with(15, ['draft', 'published', 'live'])
            ->andReturn(2);

        $quotaService = new PlanQuotaService($quotaRepo);

        // Moving an already-active tournament from published -> live should NOT check active limit
        $activeTournament = new Tournament(['created_by' => 15, 'status' => TournamentStatus::Published]);
        $quotaService->assertCanActivateTournament(15, $activeTournament, TournamentStatus::Live);

        // Moving completed -> live MUST block when active count is already at limit (2)
        $completedTournament = new Tournament(['created_by' => 15, 'status' => TournamentStatus::Completed]);

        $this->expectException(PlanQuotaException::class);
        $quotaService->assertCanActivateTournament(15, $completedTournament, TournamentStatus::Live);
    }

    public function test_free_organizer_stage_round_and_automation_features_are_gated(): void
    {
        $quotaRepo = Mockery::mock(PlanQuotaRepositoryInterface::class);
        $quotaRepo->shouldReceive('findActiveUserSubscription')->with(15)->andReturnNull();
        $quotaRepo->shouldReceive('findPlanBySlug')->with('free-starter')->andReturnNull();
        $quotaRepo->shouldReceive('countActiveTournamentsForOrganizer')
            ->with(15, ['draft', 'published', 'live'])
            ->andReturn(1);
        $quotaRepo->shouldReceive('countStagesForTournament')->once()->with(55)->andReturn(1);
        $quotaRepo->shouldReceive('countRoundsForTournament')->once()->with(55)->andReturn(2);

        $quotaService = new PlanQuotaService($quotaRepo);

        try {
            $quotaService->assertCanAddStage(15, 55);
            $this->fail('Expected stage quota exception.');
        } catch (PlanQuotaException $e) {
            $this->assertSame('max_stages_per_tournament', $e->getFeatureKey());
        }

        try {
            $quotaService->assertCanAddRound(15, 55);
            $this->fail('Expected round quota exception.');
        } catch (PlanQuotaException $e) {
            $this->assertSame('max_rounds_per_tournament', $e->getFeatureKey());
        }

        foreach (['allow_auto_generate', 'allow_bulk_seeding', 'allow_custom_point_system', 'allow_live_scorer'] as $feature) {
            try {
                $quotaService->assertFeatureEnabled(15, $feature, 'Feature');
                $this->fail("Expected {$feature} PlanQuotaException.");
            } catch (PlanQuotaException $e) {
                $this->assertSame($feature, $e->getFeatureKey());
            }
        }
    }

    public function test_pro_and_esports_suite_subscriptions_unlock_higher_limits_and_10000_teams(): void
    {
        $proPlan = $this->makePlanWithFeatures('pro-organizer', 'Pro Organizer', 19.00, 512, 10, [
            'Max Stages Per Tournament'      => '4 Stages',
            'Max Rounds Per Tournament'      => '8 Rounds',
            'Auto-Generate Groups & Matches' => 'Yes',
            'Bulk Seeding & Auto-Distribute' => 'Yes',
            'Custom Point Systems'           => 'Yes',
            'Live Scorer & OBS Overlay'      => 'Yes',
            'White-Label OBS Overlay'        => 'No',
        ]);
        $proSubscription = new UserSubscription(['user_id' => 21, 'status' => 'active']);
        $proSubscription->setRelation('plan', $proPlan);

        $esportsPlan = $this->makePlanWithFeatures('esports-suite', 'Esports Suite', 49.00, 10000, null, [
            'Max Stages Per Tournament'      => 'Unlimited',
            'Max Rounds Per Tournament'      => 'Unlimited',
            'Auto-Generate Groups & Matches' => 'Yes',
            'Bulk Seeding & Auto-Distribute' => 'Yes',
            'Custom Point Systems'           => 'Yes',
            'Live Scorer & OBS Overlay'      => 'Yes',
            'White-Label OBS Overlay'        => 'Yes',
        ]);
        $esportsSubscription = new UserSubscription(['user_id' => 22, 'status' => 'active']);
        $esportsSubscription->setRelation('plan', $esportsPlan);

        $quotaRepo = Mockery::mock(PlanQuotaRepositoryInterface::class);
        $quotaRepo->shouldReceive('findActiveUserSubscription')->with(21)->andReturn($proSubscription);
        $quotaRepo->shouldReceive('findActiveUserSubscription')->with(22)->andReturn($esportsSubscription);
        $quotaRepo->shouldReceive('countActiveTournamentsForOrganizer')
            ->with(21, ['draft', 'published', 'live'])
            ->andReturn(4);
        $quotaRepo->shouldReceive('countActiveTournamentsForOrganizer')
            ->with(22, ['draft', 'published', 'live'])
            ->andReturn(25);

        $service = new PlanQuotaService($quotaRepo);

        // Pro allows 512 teams & Live Scorer, blocks 10,000 teams
        $service->assertCanCreateTournament(21, 512);
        $service->assertFeatureEnabled(21, 'allow_live_scorer', 'Live Match Scorer');

        try {
            $service->assertMaxTeamsWithinPlan(21, 10000);
            $this->fail('Expected Pro plan to block 10000 teams.');
        } catch (PlanQuotaException $e) {
            $this->assertSame('max_teams', $e->getFeatureKey());
        }

        // Esports Suite allows 10,000 teams and unlimited active tournaments + white-label OBS
        $service->assertCanCreateTournament(22, 10000);
        $service->assertFeatureEnabled(22, 'allow_white_label_obs', 'White-Label OBS');
        $this->assertTrue(true);
    }

    public function test_free_organizer_live_scorer_endpoint_redirects_on_web_and_returns_403_json_on_api(): void
    {
        $organizer = new class extends User {
            public function hasRole($roles, ?string $guard = null): bool
            {
                return in_array(RoleEnum::Organizer->value, (array) $roles, true);
            }
        };
        $organizer->id = 15;
        $organizer->setRelation('roles', new EloquentCollection());

        $tournament = new Tournament(['created_by' => 15, 'name' => 'Free Scrim']);
        $tournament->id = 77;
        $stage = new Stage(['tournament_id' => 77]);
        $stage->setRelation('tournament', $tournament);
        $round = new Round(['stage_id' => 1]);
        $round->setRelation('stage', $stage);
        $group = new Group(['round_id' => 1]);
        $group->setRelation('round', $round);
        $match = new GameMatch(['group_id' => 1, 'name' => 'Match 1']);
        $match->id = 505;
        $match->setRelation('group', $group);

        $liveRepo = Mockery::mock(LiveMatchScoreRepositoryInterface::class);
        $liveRepo->shouldReceive('findMatchWithContext')->twice()->with(505)->andReturn($match);
        $this->app->instance(LiveMatchScoreRepositoryInterface::class, $liveRepo);

        $quotaRepo = Mockery::mock(PlanQuotaRepositoryInterface::class);
        $quotaRepo->shouldReceive('findActiveUserSubscription')->twice()->with(15)->andReturnNull();
        $quotaRepo->shouldReceive('findPlanBySlug')->twice()->with('free-starter')->andReturnNull();
        $quotaRepo->shouldReceive('countActiveTournamentsForOrganizer')
            ->twice()
            ->with(15, ['draft', 'published', 'live'])
            ->andReturn(1);
        $this->app->instance(PlanQuotaRepositoryInterface::class, $quotaRepo);

        $this->actingAs($organizer)
            ->withoutMiddleware(RoleMiddleware::class)
            ->get('/organizer/matches/505/live')
            ->assertRedirect('/organizer/tournaments/77?tab=matches')
            ->assertSessionHas('error');

        $this->actingAs($organizer)
            ->withoutMiddleware(RoleMiddleware::class)
            ->postJson('/organizer/matches/505/live/start')
            ->assertForbidden()
            ->assertJsonPath('success', false);
    }

    public function test_player_portal_never_requires_or_queries_subscription_plans(): void
    {
        $player = new class extends User {
            public function hasRole($roles, ?string $guard = null): bool
            {
                return in_array(RoleEnum::Player->value, (array) $roles, true);
            }
        };
        $player->id = 88;
        $player->name = 'Free Player';
        $player->email = 'player@tournax.test';
        $player->setRelation('roles', new EloquentCollection());

        // PlanQuotaRepository must NEVER be invoked during Player Portal visits
        $quotaRepo = Mockery::mock(PlanQuotaRepositoryInterface::class);
        $quotaRepo->shouldNotReceive('findActiveUserSubscription');
        $quotaRepo->shouldNotReceive('findPlanBySlug');
        $quotaRepo->shouldNotReceive('countActiveTournamentsForOrganizer');
        $this->app->instance(PlanQuotaRepositoryInterface::class, $quotaRepo);

        $dashboardRepo = Mockery::mock(PlayerDashboardRepositoryInterface::class)->shouldIgnoreMissing();
        $dashboardRepo->shouldReceive('getPlayerRosterEntries')->once()->with(88)->andReturn(new EloquentCollection());
        $dashboardRepo->shouldReceive('getPlayerAggregateStats')->andReturn([
            'matches_played' => 0,
            'total_kills'    => 0,
            'total_damage'   => 0,
            'avg_finish'     => 0.0,
        ]);
        $dashboardRepo->shouldReceive('countActiveTournamentsForTeams')->andReturn(0);
        $dashboardRepo->shouldReceive('getNextActionableMatch')->andReturnNull();
        $dashboardRepo->shouldReceive('getJoinedTournaments')->andReturn(new EloquentCollection());
        $dashboardRepo->shouldReceive('getTournamentStandingsForTeams')->andReturn(new EloquentCollection());
        $this->app->instance(PlayerDashboardRepositoryInterface::class, $dashboardRepo);

        $participationRepo = Mockery::mock(TournamentParticipationRepositoryInterface::class);
        $participationRepo->shouldReceive('getByUser')->once()->with(88)->andReturn(new EloquentCollection());
        $this->app->instance(TournamentParticipationRepositoryInterface::class, $participationRepo);

        $statsRepo = Mockery::mock(PlayerStatsRepositoryInterface::class);
        $statsRepo->shouldReceive('getGameProfilesForUser')->once()->with(88)->andReturn(new EloquentCollection());
        $this->app->instance(PlayerStatsRepositoryInterface::class, $statsRepo);

        $this->actingAs($player)
            ->withoutMiddleware(RoleMiddleware::class)
            ->get('/player/dashboard')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Player/Dashboard')
                ->where('auth.user.organizer_plan', null)
            );
    }

    public function test_admin_subscription_plan_web_routes_and_requests_support_forever_and_10000_teams(): void
    {
        $this->assertSame(url('/subscription-plans/1'), route('subscription-plans.update', 1));
        $this->assertSame(url('/subscription-plans'), route('subscription-plans.store'));

        $storeRules = (new StoreSubscriptionPlanRequest())->rules();
        $this->assertFalse(Validator::make([
            'name'          => 'Enterprise',
            'slug'          => 'enterprise-plan',
            'price'         => 49,
            'billing_cycle' => 'monthly',
            'max_teams'     => 10000,
        ], [
            'name'          => $storeRules['name'],
            'price'         => $storeRules['price'],
            'billing_cycle' => $storeRules['billing_cycle'],
            'max_teams'     => $storeRules['max_teams'],
        ])->fails());

        $updateRules = (new UpdateSubscriptionPlanRequest())->rules();
        $this->assertFalse(Validator::make([
            'name'          => 'Free Starter',
            'price'         => 0,
            'billing_cycle' => 'forever',
            'max_teams'     => 32,
        ], [
            'name'          => $updateRules['name'],
            'price'         => $updateRules['price'],
            'billing_cycle' => $updateRules['billing_cycle'],
            'max_teams'     => $updateRules['max_teams'],
        ])->fails());
    }

    /**
     * @param array<string, string> $featureValues
     */
    private function makePlanWithFeatures(
        string $slug,
        string $name,
        float $price,
        ?int $maxTeams,
        ?int $maxTournaments,
        array $featureValues,
    ): SubscriptionPlan {
        $plan = new SubscriptionPlan([
            'slug'            => $slug,
            'name'            => $name,
            'price'           => $price,
            'is_active'       => true,
            'max_teams'       => $maxTeams,
            'max_tournaments' => $maxTournaments,
        ]);

        $features = new EloquentCollection();
        foreach ($featureValues as $featureName => $val) {
            $feature = new SubscriptionFeature(['name' => $featureName]);
            $feature->setRelation('pivot', (object) ['value' => $val]);
            $features->add($feature);
        }

        $plan->setRelation('features', $features);

        return $plan;
    }
}
