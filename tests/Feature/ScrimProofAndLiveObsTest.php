<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Enums\MatchStatus;
use App\Enums\MatchSubmissionStatus;
use App\Enums\MatchSubmissionType;
use App\Enums\ObsLeaderboardScope;
use App\Enums\ScrimSessionStatus;
use App\Events\LiveScoreUpdated;
use App\Models\Game;
use App\Models\GameMatch;
use App\Models\LiveMatchScore;
use App\Models\MatchResultSubmission;
use App\Models\PointSystem;
use App\Models\ScrimSeries;
use App\Models\ScrimSession;
use App\Models\ScrimSlotTemplate;
use App\Models\SubscriptionPlan;
use App\Models\Team;
use App\Models\User;
use App\Models\UserSubscription;
use App\Repositories\Contracts\LiveMatchScoreRepositoryInterface;
use App\Repositories\Contracts\MatchRepositoryInterface;
use App\Repositories\Contracts\MatchResultSubmissionRepositoryInterface;
use App\Repositories\Contracts\NotificationRepositoryInterface;
use App\Repositories\Contracts\PlanQuotaRepositoryInterface;
use App\Services\LiveLeaderboardService;
use App\Services\MatchResultService;
use App\Services\PlanQuotaService;
use App\Services\Player\PlayerNotificationService;
use Illuminate\Database\Eloquent\Collection as EloquentCollection;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Inertia\Testing\AssertableInertia as Assert;
use Mockery;
use Spatie\Permission\Middleware\RoleMiddleware;
use Tests\TestCase;

class ScrimProofAndLiveObsTest extends TestCase
{
    public function test_player_can_upload_proof_for_scrim_match_and_locked_session_rejects_upload(): void
    {
        $this->withoutMiddleware([RoleMiddleware::class]);
        Storage::fake('public');

        $player = new User(['name' => 'Scrim Captain', 'email' => 'scrimcap@tournax.gg']);
        $player->id = 40;
        $player->setRelation('roles', new EloquentCollection());

        $match = $this->makeScrimMatch(matchId: 201, organizerId: 12, status: MatchStatus::Completed);

        $repo = Mockery::mock(MatchResultSubmissionRepositoryInterface::class);
        $repo->shouldReceive('findMatchForSubmission')->twice()->with(201)->andReturn($match);
        $repo->shouldReceive('teamIsAssignedToMatch')->twice()->with($match, 301)->andReturnTrue();
        $repo->shouldReceive('userCanSubmitForTeam')->twice()->with(40, 301, null)->andReturnTrue();
        $repo->shouldReceive('countPendingDisputesForTeamInMatch')->once()->with(201, 301)->andReturn(0);
        $repo->shouldReceive('create')->once()->andReturnUsing(function (array $data): MatchResultSubmission {
            $sub = new MatchResultSubmission($data);
            $sub->id = 77;
            $sub->setRelation('team', new Team(['name' => 'Alpha', 'short_name' => 'ALP']));
            return $sub;
        });
        $this->app->instance(MatchResultSubmissionRepositoryInterface::class, $repo);

        $notifRepo = Mockery::mock(NotificationRepositoryInterface::class);
        $this->app->instance(NotificationRepositoryInterface::class, $notifRepo);
        $this->app->instance(PlayerNotificationService::class, new PlayerNotificationService($notifRepo));

        $this->actingAs($player)
            ->postJson('/player/matches/submissions', [
                'match_id'      => 201,
                'team_id'       => 301,
                'type'          => MatchSubmissionType::Dispute->value,
                'claimed_rank'  => 1,
                'claimed_kills' => 12,
                'reason'        => 'Screenshot proves 12 team kills in daily scrim',
                'images'        => [UploadedFile::fake()->image('scrim_proof.png')->size(200)],
            ])
            ->assertCreated()
            ->assertJsonPath('data.id', 77);

        // Once the ScrimSession is marked Completed, proof uploads are locked
        $match->scrimSession->status = ScrimSessionStatus::Completed;

        $this->actingAs($player)
            ->postJson('/player/matches/submissions', [
                'match_id' => 201,
                'team_id'  => 301,
                'type'     => MatchSubmissionType::Proof->value,
                'images'   => [UploadedFile::fake()->image('late_proof.png')->size(150)],
            ])
            ->assertStatus(422);
    }

    public function test_organizer_can_open_scrim_proofs_page_and_other_organizer_is_forbidden(): void
    {
        $this->withoutMiddleware([RoleMiddleware::class]);

        $owner = new User(['name' => 'Scrim Owner', 'email' => 'owner@tournax.gg']);
        $owner->id = 12;
        $owner->setRelation('roles', new EloquentCollection());

        $intruder = new User(['name' => 'Other Org', 'email' => 'other@tournax.gg']);
        $intruder->id = 99;
        $intruder->setRelation('roles', new EloquentCollection());

        $match = $this->makeScrimMatch(matchId: 202, organizerId: 12);
        $team  = new Team(['name' => 'Team Alpha', 'short_name' => 'ALPH']);
        $team->id = 301;

        $sub = new MatchResultSubmission([
            'match_id'     => 202,
            'team_id'      => 301,
            'submitted_by' => 40,
            'type'         => MatchSubmissionType::Proof,
            'status'       => MatchSubmissionStatus::Pending,
            'image_paths'  => ['match-proofs/202/test.png'],
        ]);
        $sub->id = 55;
        $sub->setRelation('team', $team);
        $sub->setRelation('submittedBy', new User(['name' => 'Cap']));

        $repo = Mockery::mock(MatchResultSubmissionRepositoryInterface::class);
        $repo->shouldReceive('findMatchForSubmission')->twice()->with(202)->andReturn($match);
        $repo->shouldReceive('getForMatch')->once()->with(202)->andReturn(new EloquentCollection([$sub]));
        $this->app->instance(MatchResultSubmissionRepositoryInterface::class, $repo);

        $this->actingAs($owner)
            ->get('/organizer/matches/202/proofs')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Organizer/Matches/Proofs')
                ->where('is_scrim', true)
                ->where('tournament.name', 'Evening BGMI Scrims')
                ->where('hierarchy.group', '7 PM Lobby')
                ->where('back_url', route('organizer.scrims.show', ['scrim' => 50, 'tab' => 'matches']))
                ->has('submissions', 1)
            );

        $this->actingAs($intruder)
            ->get('/organizer/matches/202/proofs')
            ->assertForbidden();
    }

    public function test_organizer_can_open_and_finalize_scrim_live_scorer_and_broadcast_scrim_channel(): void
    {
        $this->withoutMiddleware([RoleMiddleware::class]);

        $owner = new User(['name' => 'Scrim Owner', 'email' => 'owner@tournax.gg']);
        $owner->id = 12;
        $owner->setRelation('roles', new EloquentCollection());

        $match = $this->makeScrimMatch(matchId: 205, organizerId: 12, status: MatchStatus::Live);

        $team = new Team(['name' => 'GodLike', 'short_name' => 'GODL']);
        $team->id = 301;
        $team->setRelation('pivot', (object) ['slot' => 1]);
        $match->setRelation('teams', new EloquentCollection([$team]));

        $score = new LiveMatchScore([
            'match_id'       => 205,
            'team_id'        => 301,
            'alive_players'  => 4,
            'is_eliminated'  => false,
            'kills'          => 9,
            'bonus_points'   => 0,
            'penalty_points' => 0,
        ]);
        $score->id = 801;
        $score->setRelation('team', $team);

        $feature = new \App\Models\SubscriptionFeature(['name' => 'allow_live_scorer']);
        $feature->setRelation('pivot', (object) ['value' => 'true']);

        $plan = new SubscriptionPlan([
            'slug'  => 'pro-organizer',
            'name'  => 'Pro Organizer',
            'price' => 499,
        ]);
        $plan->id = 3;
        $plan->setRelation('features', new EloquentCollection([$feature]));
        $sub = new UserSubscription(['user_id' => 12, 'plan_id' => 3]);
        $sub->setRelation('plan', $plan);

        $quotaRepo = Mockery::mock(PlanQuotaRepositoryInterface::class);
        $quotaRepo->shouldReceive('findActiveUserSubscription')->twice()->with(12)->andReturn($sub);
        $quotaRepo->shouldReceive('countActiveTournamentsForOrganizer')->twice()->with(12, Mockery::any())->andReturn(0);
        $this->app->instance(PlanQuotaRepositoryInterface::class, $quotaRepo);
        $this->app->instance(PlanQuotaService::class, new PlanQuotaService($quotaRepo));

        $liveRepo = Mockery::mock(LiveMatchScoreRepositoryInterface::class);
        $liveRepo->shouldReceive('findMatchWithContext')->times(4)->with(205)->andReturn($match);
        $liveRepo->shouldReceive('findMatchWithContextForUpdate')->once()->with(205)->andReturn($match);
        $liveRepo->shouldReceive('loadScrimSessionsForLiveScorer')->once()->with($match->scrimSession->series, 100)->andReturn($match->scrimSession->series);
        $liveRepo->shouldReceive('ensureScrimObsToken')->once()->with($match->scrimSession->series)->andReturn('scrim_obs_token_32');
        $liveRepo->shouldReceive('getByMatch')->once()->with(205)->andReturn(new EloquentCollection([$score]));
        $liveRepo->shouldReceive('getByMatchForUpdate')->once()->with(205)->andReturn(new EloquentCollection([$score]));
        $liveRepo->shouldReceive('bumpLiveVersion')->once()->with($match)->andReturn(1);
        $liveRepo->shouldReceive('clearByMatch')->once()->with(205);
        $this->app->instance(LiveMatchScoreRepositoryInterface::class, $liveRepo);

        $matchRepo = Mockery::mock(MatchRepositoryInterface::class);
        $matchRepo->shouldReceive('findById')->zeroOrMoreTimes();
        $this->app->instance(MatchRepositoryInterface::class, $matchRepo);

        $resultService = Mockery::mock(MatchResultService::class);
        $resultService->shouldReceive('submitResults')->once();
        $this->app->instance(MatchResultService::class, $resultService);

        $leaderboard = Mockery::mock(LiveLeaderboardService::class);
        $leaderboard->shouldReceive('resolveScoringRules')->once()->with($match)->andReturn([1.0, [1 => 10.0]]);
        $leaderboard->shouldReceive('getScrimScopeStandings')
            ->twice()
            ->with($match->scrimSession->series, ObsLeaderboardScope::Match, 205)
            ->andReturn([
                'tournament_id'   => 0,
                'scrim_series_id' => 50,
                'tournament_name' => 'Evening BGMI Scrims',
                'game_name'       => 'BGMI',
                'scope'           => 'match',
                'standings'       => [['team_id' => 301, 'team_name' => 'GodLike', 'kills' => 9, 'points' => 19, 'is_eliminated' => false, 'alive_players' => 4, 'rank' => 1]],
            ]);
        $this->app->instance(LiveLeaderboardService::class, $leaderboard);

        DB::shouldReceive('transaction')->once()->andReturnUsing(static fn ($cb) => $cb());

        $this->actingAs($owner)
            ->get('/organizer/matches/205/live')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Organizer/Matches/LiveScorer')
                ->where('isScrim', true)
                ->where('obsToken', 'scrim_obs_token_32')
                ->where('scrimSeries.id', 50)
            );

        $this->actingAs($owner)
            ->post('/organizer/matches/205/live/finalize')
            ->assertRedirect(route('organizer.scrims.show', ['scrim' => 50, 'tab' => 'standings']));

        $event = new LiveScoreUpdated(
            tournamentId:   0,
            stageId:        0,
            roundId:        0,
            groupId:        0,
            matchId:        205,
            action:         'kill_plus',
            scrimSeriesId:  50,
            scrimSessionId: 100,
        );
        $channels = $event->broadcastOn();
        $this->assertSame('obs.scrim.50', $channels[0]->name);
        $this->assertSame(50, $event->broadcastWith()['scrim_series_id']);
        $this->assertSame(100, $event->broadcastWith()['scrim_session_id']);
    }

    public function test_obs_overlay_page_and_json_work_with_scrim_obs_token(): void
    {
        $match  = $this->makeScrimMatch(matchId: 210, organizerId: 12, status: MatchStatus::Live);
        $series = $match->scrimSession->series;
        $series->obs_token = 'scrim_live_obs_999';

        $repo = Mockery::mock(LiveMatchScoreRepositoryInterface::class);
        $repo->shouldReceive('findTournamentByObsToken')->twice()->with('scrim_live_obs_999')->andReturnNull();
        $repo->shouldReceive('findScrimSeriesByObsToken')->twice()->with('scrim_live_obs_999')->andReturn($series);
        $repo->shouldReceive('findMatchInScrimSeries')->twice()->with(50, 210)->andReturn($match);
        $this->app->instance(LiveMatchScoreRepositoryInterface::class, $repo);

        $payload = [
            'tournament_id'   => 0,
            'scrim_series_id' => 50,
            'tournament_name' => 'Evening BGMI Scrims',
            'game_name'       => 'BGMI',
            'scope'           => 'match',
            'scope_label'     => 'Match 1',
            'subtitle'        => '7 PM Lobby · Erangel',
            'target_id'       => 210,
            'scope_ids'       => ['match_id' => 210, 'scrim_session_id' => 100, 'scrim_series_id' => 50],
            'is_live'         => true,
            'alive_squads'    => 1,
            'total_squads'    => 1,
            'alive_players'   => 4,
            'max_players'     => 4,
            'standings'       => [],
        ];

        $leaderboard = Mockery::mock(LiveLeaderboardService::class);
        $leaderboard->shouldReceive('getScrimScopeStandings')
            ->twice()
            ->with($series, ObsLeaderboardScope::Match, 210, null)
            ->andReturn($payload);
        $this->app->instance(LiveLeaderboardService::class, $leaderboard);

        $this->get('/obs/scrim_live_obs_999?scope=match&target_id=210')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Obs/Overlay')
                ->where('channelName', 'obs.scrim.50')
                ->where('initialData.scrim_series_id', 50)
            );

        $this->getJson('/obs/scrim_live_obs_999/data?scope=match&target_id=210')
            ->assertOk()
            ->assertJsonPath('scrim_series_id', 50);
    }

    private function makeScrimMatch(int $matchId, int $organizerId, MatchStatus $status = MatchStatus::Completed): GameMatch
    {
        $game = new Game(['name' => 'BGMI']);
        $game->id = 1;

        $ps = new PointSystem(['kill_point' => 1]);
        $ps->id = 10;
        $ps->setRelation('rules', new EloquentCollection());

        $series = new ScrimSeries([
            'created_by' => $organizerId,
            'name'       => 'Evening BGMI Scrims',
            'obs_token'  => 'scrim_obs_token_32',
        ]);
        $series->id = 50;
        $series->setRelation('game', $game);
        $series->setRelation('pointSystem', $ps);
        $series->setRelation('sessions', new EloquentCollection());

        $slot = new ScrimSlotTemplate(['label' => '7 PM Lobby']);
        $slot->id = 15;

        $session = new ScrimSession([
            'scrim_series_id' => 50,
            'status'          => ScrimSessionStatus::Open,
        ]);
        $session->id = 100;
        $session->setRelation('series', $series);
        $session->setRelation('slotTemplate', $slot);
        $session->setRelation('pointSystem', $ps);

        $match = new GameMatch([
            'scrim_session_id' => 100,
            'match_number'     => 1,
            'name'             => 'Scrim Match 1',
            'map'              => 'Erangel',
            'status'           => $status,
        ]);
        $match->id = $matchId;
        $match->setRelation('scrimSession', $session);
        $match->setRelation('results', new EloquentCollection());
        $match->setRelation('teams', new EloquentCollection());

        return $match;
    }
}
