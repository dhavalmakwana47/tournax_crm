<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Enums\MatchStatus;
use App\Enums\ParticipationRequestStatusEnum;
use App\Enums\PlayerRole;
use App\Enums\PlayerStatus;
use App\Enums\TournamentMode;
use App\Enums\TournamentStatus;
use App\Enums\TournamentTeamStatus;
use App\Models\Game;
use App\Models\GameMatch;
use App\Models\Group;
use App\Models\Player;
use App\Models\PlayerGameProfile;
use App\Models\Round;
use App\Models\Stage;
use App\Models\Team;
use App\Models\Tournament;
use App\Models\TournamentLeaderboard;
use App\Models\TournamentParticipationRequest;
use App\Models\TournamentTeam;
use App\Models\User;
use App\Repositories\Contracts\PlayerDashboardRepositoryInterface;
use App\Repositories\Contracts\PlayerStatsRepositoryInterface;
use App\Repositories\Contracts\TeamRepositoryInterface;
use App\Repositories\Contracts\TournamentParticipationRepositoryInterface;
use App\Repositories\Contracts\TournamentRepositoryInterface;
use App\Services\Player\MatchRoomVaultFormatter;
use App\Services\Player\PlayerDashboardService;
use App\Services\Player\PlayerParticipationRequestService;
use App\Services\TournamentRegistrationService;
use Illuminate\Database\Eloquent\Collection as EloquentCollection;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Inertia\Testing\AssertableInertia as Assert;
use Mockery;
use Spatie\Permission\Middleware\RoleMiddleware;
use Tests\TestCase;

class PlayerDashboardTest extends TestCase
{
    public function test_guests_and_non_players_cannot_access_player_dashboard(): void
    {
        $this->get('/player/dashboard')->assertRedirect(route('portal.login'));

        $organizer = new class extends User {
            public function hasAnyRole(...$roles): bool
            {
                return false;
            }

            public function hasRole($roles, ?string $guard = null): bool
            {
                return false;
            }
        };
        $organizer->id = 77;
        $organizer->setRelation('roles', new EloquentCollection());

        $this->actingAs($organizer)->get('/player/dashboard')->assertForbidden();
    }

    public function test_player_dashboard_renders_live_metrics_and_sections_for_authenticated_player(): void
    {
        $user = new User(['name' => 'Aarav', 'email' => 'player@tournax.test']);
        $user->id = 42;
        $user->setRelation('roles', new EloquentCollection());

        [$rosterEntries, $nextMatch, $joinedTournaments, $standings, $applications] = $this->buildSampleModels($user->id);

        $dashboardRepo = Mockery::mock(PlayerDashboardRepositoryInterface::class);
        $dashboardRepo->shouldReceive('getPlayerRosterEntries')
            ->once()
            ->with(42)
            ->andReturn($rosterEntries);
        $dashboardRepo->shouldReceive('getPlayerAggregateStats')
            ->once()
            ->with([101], [10])
            ->andReturn([
                'matches_played' => 14,
                'total_kills' => 38,
                'total_damage' => 4250,
                'avg_finish' => 3.5,
            ]);
        $dashboardRepo->shouldReceive('countActiveTournamentsForTeams')
            ->once()
            ->with([10])
            ->andReturn(2);
        $dashboardRepo->shouldReceive('getNextActionableMatch')
            ->once()
            ->with([10])
            ->andReturn($nextMatch);
        $dashboardRepo->shouldReceive('getJoinedTournaments')
            ->once()
            ->with([10])
            ->andReturn($joinedTournaments);
        $dashboardRepo->shouldReceive('getTournamentStandingsForTeams')
            ->once()
            ->with([55], [10])
            ->andReturn($standings);

        $participationRepo = Mockery::mock(TournamentParticipationRepositoryInterface::class);
        $participationRepo->shouldReceive('getByUser')
            ->once()
            ->with(42)
            ->andReturn($applications);

        $gameProfile = new PlayerGameProfile([
            'user_id'        => 42,
            'game_id'        => 1,
            'in_game_name'   => 'AaravIGL',
            'game_uid'       => '5123456789',
            'preferred_role' => PlayerRole::IGL,
        ]);
        $gameProfile->id = 7;
        $gameProfile->setRelation('game', new Game(['name' => 'BGMI', 'slug' => 'bgmi']));

        $statsRepo = Mockery::mock(PlayerStatsRepositoryInterface::class);
        $statsRepo->shouldReceive('getGameProfilesForUser')
            ->once()
            ->with(42)
            ->andReturn(new EloquentCollection([$gameProfile]));

        $this->app->instance(PlayerDashboardRepositoryInterface::class, $dashboardRepo);
        $this->app->instance(TournamentParticipationRepositoryInterface::class, $participationRepo);
        $this->app->instance(PlayerStatsRepositoryInterface::class, $statsRepo);

        $response = $this->actingAs($user)
            ->withoutMiddleware(RoleMiddleware::class)
            ->get('/player/dashboard');

        $response->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Player/Dashboard')
                ->where('dashboard.kpis.activeTournaments', 2)
                ->where('dashboard.kpis.matchesPlayed', 14)
                ->where('dashboard.kpis.totalKills', 38)
                ->where('dashboard.kpis.avgFinish', 3.5)
                ->where('dashboard.kpis.pendingApplications', 1)
                ->where('dashboard.kpis.approvedApplications', 1)
                ->where('dashboard.nextMatch.lobbyGroup', 'Group Alpha')
                ->where('dashboard.nextMatch.assignedSlot', 7)
                ->where('dashboard.nextMatch.map', 'Erangel')
                ->where('dashboard.nextMatch.tournament.url', '/tournaments/bgmi-winter-series')
                ->where('dashboard.joinedTournaments.0.statusLabel', 'Live')
                ->where('dashboard.joinedTournaments.0.standing.rank', 2)
                ->where('dashboard.joinedTournaments.0.standing.points', 94)
                ->where('dashboard.squads.0.name', 'Apex Phantoms')
                ->where('dashboard.squads.0.members.0.isCurrentUser', true)
                ->where('dashboard.gameProfiles.0.in_game_name', 'AaravIGL')
                ->where('dashboard.gameProfiles.0.game_uid', '5123456789')
                ->where('dashboard.gameProfiles.0.preferred_role', 'igl')
                ->has('dashboard.recentApplications', 2)
            );
    }

    public function test_player_dashboard_service_returns_clean_empty_payload_when_player_has_no_teams_or_requests(): void
    {
        $dashboardRepo = Mockery::mock(PlayerDashboardRepositoryInterface::class);
        $dashboardRepo->shouldReceive('getPlayerRosterEntries')->once()->with(99)->andReturn(collect());
        $dashboardRepo->shouldReceive('getPlayerAggregateStats')->once()->with([], [])->andReturn([
            'matches_played' => 0,
            'total_kills' => 0,
            'total_damage' => 0,
            'avg_finish' => null,
        ]);
        $dashboardRepo->shouldReceive('countActiveTournamentsForTeams')->once()->with([])->andReturn(0);
        $dashboardRepo->shouldReceive('getNextActionableMatch')->once()->with([])->andReturn(null);
        $dashboardRepo->shouldReceive('getJoinedTournaments')->once()->with([])->andReturn(collect());

        $participationRepo = Mockery::mock(TournamentParticipationRepositoryInterface::class);
        $participationRepo->shouldReceive('getByUser')->once()->with(99)->andReturn(new EloquentCollection());

        $requestService = new PlayerParticipationRequestService(
            $participationRepo,
            new TournamentRegistrationService(
                Mockery::mock(TournamentRepositoryInterface::class),
                Mockery::mock(TeamRepositoryInterface::class),
                $participationRepo,
            ),
        );

        $service = new PlayerDashboardService($dashboardRepo, $participationRepo, $requestService, new MatchRoomVaultFormatter());
        $payload = $service->buildDashboard(99);

        $this->assertSame(0, $payload['kpis']['activeTournaments']);
        $this->assertSame(0, $payload['kpis']['matchesPlayed']);
        $this->assertSame(0, $payload['kpis']['totalKills']);
        $this->assertNull($payload['kpis']['avgFinish']);
        $this->assertSame(0, $payload['kpis']['pendingApplications']);
        $this->assertNull($payload['nextMatch']);
        $this->assertSame([], $payload['joinedTournaments']);
        $this->assertSame([], $payload['squads']);
        $this->assertSame([], $payload['recentApplications']);
    }

    /**
     * @return array{0: Collection, 1: GameMatch, 2: Collection, 3: Collection, 4: Collection}
     */
    private function buildSampleModels(int $userId): array
    {
        $team = new Team(['name' => 'Apex Phantoms', 'short_name' => 'APX', 'country' => 'IN']);
        $team->id = 10;

        $me = new Player([
            'team_id' => 10,
            'user_id' => $userId,
            'name' => 'AaravIGL',
            'game_uid' => '5123456789',
            'role' => PlayerRole::IGL,
            'status' => PlayerStatus::Active,
        ]);
        $me->id = 101;

        $teammate = new Player([
            'team_id' => 10,
            'user_id' => null,
            'name' => 'BlazeFragger',
            'game_uid' => '5987654321',
            'role' => PlayerRole::Fragger,
            'status' => PlayerStatus::Active,
        ]);
        $teammate->id = 102;

        $team->setRelation('players', collect([$me, $teammate]));
        $me->setRelation('team', $team);

        $game = new Game(['name' => 'BGMI', 'slug' => 'bgmi']);
        $game->id = 1;

        $tournament = new Tournament([
            'game_id' => 1,
            'name' => 'BGMI Winter Series',
            'slug' => 'bgmi-winter-series',
            'status' => TournamentStatus::Live,
            'mode' => TournamentMode::Squad,
            'start_date' => Carbon::now()->subDay(),
        ]);
        $tournament->id = 55;
        $tournament->setRelation('game', $game);
        $tournament->setRelation('settings', null);

        $stage = new Stage(['tournament_id' => 55, 'name' => 'Group Stage']);
        $stage->id = 70;
        $stage->setRelation('tournament', $tournament);

        $round = new Round(['stage_id' => 70, 'name' => 'Round 1', 'round_number' => 1]);
        $round->id = 80;
        $round->setRelation('stage', $stage);

        $group = new Group(['round_id' => 80, 'name' => 'Group Alpha']);
        $group->id = 90;
        $group->setRelation('round', $round);

        $assignedTeam = clone $team;
        $assignedTeam->setRelation('pivot', (object) ['slot' => 7, 'lane' => 'North']);

        $match = new GameMatch([
            'group_id' => 90,
            'match_number' => 3,
            'name' => 'Match 3',
            'map' => 'Erangel',
            'status' => MatchStatus::Scheduled,
            'scheduled_at' => Carbon::now()->addHours(2),
        ]);
        $match->id = 300;
        $match->teams_count = 16;
        $match->setRelation('group', $group);
        $match->setRelation('teams', collect([$assignedTeam]));

        $joinedEntry = new TournamentTeam([
            'tournament_id' => 55,
            'team_id' => 10,
            'status' => TournamentTeamStatus::CheckedIn,
        ]);
        $joinedEntry->id = 400;
        $joinedEntry->setRelation('tournament', $tournament);
        $joinedEntry->setRelation('team', $team);

        $standing = new TournamentLeaderboard([
            'tournament_id' => 55,
            'team_id' => 10,
            'matches' => 6,
            'wins' => 2,
            'kills' => 31,
            'points' => 94,
            'rank' => 2,
        ]);

        $pendingApp = new TournamentParticipationRequest([
            'tournament_id' => 55,
            'user_id' => $userId,
            'reference_code' => 'REQ-PENDING1',
            'team_name' => 'Apex Phantoms',
            'short_name' => 'APX',
            'status' => ParticipationRequestStatusEnum::Pending,
        ]);
        $pendingApp->id = 501;
        $pendingApp->created_at = Carbon::now()->subHour();
        $pendingApp->setRelation('tournament', $tournament);

        $approvedApp = new TournamentParticipationRequest([
            'tournament_id' => 55,
            'user_id' => $userId,
            'reference_code' => 'REQ-APPRV1',
            'team_name' => 'Apex Phantoms',
            'short_name' => 'APX',
            'status' => ParticipationRequestStatusEnum::Approved,
        ]);
        $approvedApp->id = 502;
        $approvedApp->created_at = Carbon::now()->subDays(2);
        $approvedApp->setRelation('tournament', $tournament);

        return [
            collect([$me]),
            $match,
            collect([$joinedEntry]),
            collect([$standing]),
            new EloquentCollection([$pendingApp, $approvedApp]),
        ];
    }
}
