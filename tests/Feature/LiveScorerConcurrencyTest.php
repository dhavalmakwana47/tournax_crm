<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\SubscriptionPlan;
use App\Models\UserSubscription;
use App\Enums\MatchStatus;
use App\Enums\RoleEnum;
use App\Enums\TournamentMode;
use App\Models\Game;
use App\Models\GameMatch;
use App\Models\Group;
use App\Models\LiveMatchScore;
use App\Models\Round;
use App\Models\Stage;
use App\Models\Team;
use App\Models\Tournament;
use App\Models\User;
use App\Repositories\Contracts\LiveMatchScoreRepositoryInterface;
use App\Repositories\Contracts\PlanQuotaRepositoryInterface;
use App\Services\LiveLeaderboardService;
use App\Services\MatchResultService;
use Illuminate\Database\Eloquent\Collection as EloquentCollection;
use Illuminate\Support\Facades\DB;
use Mockery;
use Tests\TestCase;

class LiveScorerConcurrencyTest extends TestCase
{
    /**
     * @return array{0: User, 1: GameMatch, 2: LiveMatchScore, 3: LiveMatchScore}
     */
    private function makeContext(MatchStatus $status = MatchStatus::Live, int $version = 2): array
    {
        $owner = new User(['name' => 'Test Organizer', 'email' => 'org@test.local']);
        $owner->id = 42;
        $role = new \Spatie\Permission\Models\Role(['name' => RoleEnum::Organizer->value, 'guard_name' => 'web']);
        $owner->setRelation('roles', new EloquentCollection([$role]));
        $owner->setRelation('permissions', new EloquentCollection([]));

        $game = new Game(['name' => 'BGMI']);
        $tournament = new Tournament([
            'name' => 'Concurrency Cup',
            'created_by' => 42,
            'mode' => TournamentMode::Squad->value,
            'max_players_per_team' => 4,
            'obs_token' => 'obs_tok_123',
        ]);
        $tournament->id = 7;
        $tournament->setRelation('game', $game);

        $stage = new Stage(['tournament_id' => 7, 'name' => 'Finals', 'order' => 1]);
        $stage->id = 10;
        $stage->setRelation('tournament', $tournament);

        $round = new Round(['stage_id' => 10, 'name' => 'Round 1', 'round_number' => 1]);
        $round->id = 20;
        $round->setRelation('stage', $stage);

        $group = new Group(['round_id' => 20, 'name' => 'Group A', 'display_order' => 1]);
        $group->id = 30;
        $group->setRelation('round', $round);

        $match = new GameMatch([
            'group_id' => 30,
            'match_number' => 1,
            'name' => 'Match 1',
            'map' => 'Erangel',
            'status' => $status->value,
            'live_version' => $version,
        ]);
        $match->id = 159;
        $match->setRelation('group', $group);
        $match->setRelation('results', new EloquentCollection([]));

        $teamA = new Team(['name' => 'Team Alpha', 'short_name' => 'ALP']);
        $teamA->id = 101;
        $teamB = new Team(['name' => 'Team Beta', 'short_name' => 'BET']);
        $teamB->id = 102;
        $match->setRelation('teams', new EloquentCollection([$teamA, $teamB]));

        $scoreA = new LiveMatchScore([
            'match_id' => 159,
            'team_id' => 101,
            'alive_players' => 4,
            'is_eliminated' => false,
            'kills' => 1,
        ]);
        $scoreA->setRelation('team', $teamA);

        $scoreB = new LiveMatchScore([
            'match_id' => 159,
            'team_id' => 102,
            'alive_players' => 0,
            'is_eliminated' => true,
            'eliminated_rank' => 2,
            'kills' => 0,
        ]);
        $scoreB->setRelation('team', $teamB);

        // Allow plan quota check via repository interface (PlanQuotaService is final)
        $plan = new SubscriptionPlan([
            'name' => 'Esports Suite',
            'slug' => 'esports-suite',
            'price' => 49,
            'currency' => 'INR',
            'billing_cycle' => 'monthly',
            'max_teams' => 1000,
        ]);
        $plan->setRelation('features', new EloquentCollection([]));
        $sub = new UserSubscription(['status' => 'active', 'payment_type' => 'subscription', 'payment_provider' => 'razorpay']);
        $sub->setRelation('plan', $plan);

        $quotaRepo = Mockery::mock(PlanQuotaRepositoryInterface::class);
        $quotaRepo->shouldReceive('findActiveUserSubscription')->zeroOrMoreTimes()->andReturn($sub);
        $quotaRepo->shouldReceive('countActiveTournamentsForOrganizer')->zeroOrMoreTimes()->andReturn(1);
        $this->app->instance(PlanQuotaRepositoryInterface::class, $quotaRepo);

        return [$owner, $match, $scoreA, $scoreB];
    }

    public function test_stale_tab_update_returns_409_conflict_without_mutating_scores(): void
    {
        [$owner, $match, $scoreA, $scoreB] = $this->makeContext(MatchStatus::Live, version: 5);

        $liveRepo = Mockery::mock(LiveMatchScoreRepositoryInterface::class);
        $liveRepo->shouldReceive('findMatchWithContext')->twice()->with(159)->andReturn($match);
        $liveRepo->shouldReceive('findMatchWithContextForUpdate')->once()->with(159)->andReturn($match);
        $liveRepo->shouldNotReceive('saveTeamScore');
        $liveRepo->shouldNotReceive('bumpLiveVersion');
        $this->app->instance(LiveMatchScoreRepositoryInterface::class, $liveRepo);

        DB::shouldReceive('transaction')->once()->andReturnUsing(static fn ($cb) => $cb());

        $this->actingAs($owner)
            ->postJson('/organizer/matches/159/live/update', [
                'team_id' => 101,
                'action' => 'kill_plus',
                'expected_version' => 4,
            ])
            ->assertStatus(409)
            ->assertJsonPath('success', false)
            ->assertJsonPath('conflict', true)
            ->assertJsonPath('reason', 'stale_state')
            ->assertJsonPath('live_version', 5)
            ->assertJsonPath('match_status', 'live');
    }

    public function test_update_on_completed_match_returns_409_already_completed(): void
    {
        [$owner, $match] = $this->makeContext(MatchStatus::Completed, version: 8);

        $liveRepo = Mockery::mock(LiveMatchScoreRepositoryInterface::class);
        $liveRepo->shouldReceive('findMatchWithContext')->twice()->with(159)->andReturn($match);
        $liveRepo->shouldReceive('findMatchWithContextForUpdate')->once()->with(159)->andReturn($match);
        $liveRepo->shouldNotReceive('markMatchLive');
        $liveRepo->shouldNotReceive('saveTeamScore');
        $this->app->instance(LiveMatchScoreRepositoryInterface::class, $liveRepo);

        DB::shouldReceive('transaction')->once()->andReturnUsing(static fn ($cb) => $cb());

        $this->actingAs($owner)
            ->postJson('/organizer/matches/159/live/update', [
                'team_id' => 101,
                'action' => 'kill_plus',
                'expected_version' => 8,
            ])
            ->assertStatus(409)
            ->assertJsonPath('conflict', true)
            ->assertJsonPath('reason', 'already_completed')
            ->assertJsonPath('match_status', 'completed')
            ->assertJsonPath('live_version', 8);
    }

    public function test_reset_and_finalize_reject_stale_version(): void
    {
        [$owner, $match] = $this->makeContext(MatchStatus::Live, version: 6);

        $liveRepo = Mockery::mock(LiveMatchScoreRepositoryInterface::class);
        $liveRepo->shouldReceive('findMatchWithContext')->twice()->with(159)->andReturn($match);
        $liveRepo->shouldReceive('findMatchWithContextForUpdate')->twice()->with(159)->andReturn($match);
        $liveRepo->shouldNotReceive('resetMatchScores');
        $liveRepo->shouldNotReceive('clearByMatch');
        $this->app->instance(LiveMatchScoreRepositoryInterface::class, $liveRepo);

        $resultService = Mockery::mock(MatchResultService::class);
        $resultService->shouldNotReceive('submitResults');
        $this->app->instance(MatchResultService::class, $resultService);

        DB::shouldReceive('transaction')->twice()->andReturnUsing(static fn ($cb) => $cb());

        // Stale reset -> 409 JSON
        $this->actingAs($owner)
            ->postJson('/organizer/matches/159/live/reset', ['expected_version' => 5])
            ->assertStatus(409)
            ->assertJsonPath('conflict', true)
            ->assertJsonPath('reason', 'stale_state')
            ->assertJsonPath('live_version', 6);

        // Stale finalize -> redirect back with error flash
        $this->actingAs($owner)
            ->post('/organizer/matches/159/live/finalize', ['expected_version' => 5])
            ->assertSessionHas('error');
    }

    public function test_live_state_endpoint_returns_fresh_version_and_status(): void
    {
        [$owner, $match, $scoreA, $scoreB] = $this->makeContext(MatchStatus::Completed, version: 9);

        $liveRepo = Mockery::mock(LiveMatchScoreRepositoryInterface::class);
        $liveRepo->shouldReceive('findMatchWithContext')->twice()->with(159)->andReturn($match);
        $liveRepo->shouldReceive('getByMatch')->once()->with(159)->andReturn(new EloquentCollection([$scoreA, $scoreB]));
        $this->app->instance(LiveMatchScoreRepositoryInterface::class, $liveRepo);

        $leaderboard = Mockery::mock(LiveLeaderboardService::class);
        $leaderboard->shouldReceive('getScopeStandings')->once()->andReturn([
            'standings' => [
                ['team_id' => 101, 'kills' => 1, 'points' => 11, 'rank' => 1, 'is_eliminated' => false],
                ['team_id' => 102, 'kills' => 0, 'points' => 6, 'rank' => 2, 'is_eliminated' => true],
            ],
        ]);
        $this->app->instance(LiveLeaderboardService::class, $leaderboard);

        $this->actingAs($owner)
            ->getJson('/organizer/matches/159/live/state')
            ->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonPath('match_status', 'completed')
            ->assertJsonPath('live_version', 9)
            ->assertJsonPath('preview.standings.0.team_id', 101);
    }

    public function test_successful_update_increments_live_version(): void
    {
        [$owner, $match, $scoreA, $scoreB] = $this->makeContext(MatchStatus::Live, version: 2);

        $liveRepo = Mockery::mock(LiveMatchScoreRepositoryInterface::class);
        $liveRepo->shouldReceive('findMatchWithContext')->twice()->with(159)->andReturn($match);
        $liveRepo->shouldReceive('findMatchWithContextForUpdate')->once()->with(159)->andReturn($match);
        $liveRepo->shouldReceive('getByMatchForUpdate')->once()->with(159)->andReturn(new EloquentCollection([$scoreA, $scoreB]));
        $liveRepo->shouldReceive('saveTeamScore')->once()->andReturn($scoreA);
        $liveRepo->shouldReceive('getByMatch')->once()->with(159)->andReturn(new EloquentCollection([$scoreA, $scoreB]));
        $liveRepo->shouldReceive('bumpLiveVersion')->once()->with($match)->andReturn(3);
        $this->app->instance(LiveMatchScoreRepositoryInterface::class, $liveRepo);

        $leaderboard = Mockery::mock(LiveLeaderboardService::class);
        $leaderboard->shouldReceive('getScopeStandings')->once()->andReturn(['standings' => []]);
        $this->app->instance(LiveLeaderboardService::class, $leaderboard);

        DB::shouldReceive('transaction')->once()->andReturnUsing(static fn ($cb) => $cb());

        $this->actingAs($owner)
            ->postJson('/organizer/matches/159/live/update', [
                'team_id' => 101,
                'action' => 'kill_plus',
                'expected_version' => 2,
            ])
            ->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonPath('live_version', 3)
            ->assertJsonPath('match_status', 'live');
    }
}
