<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Enums\MatchStatus;
use App\Enums\ParticipationRequestStatusEnum;
use App\Enums\TournamentMode;
use App\Enums\TournamentStatus;
use App\Enums\TournamentType;
use App\Models\Game;
use App\Models\GameMatch;
use App\Models\Group;
use App\Models\Organization;
use App\Models\OrganizationLink;
use App\Models\Round;
use App\Models\Stage;
use App\Models\Tournament;
use App\Models\TournamentParticipationRequest;
use App\Models\TournamentSetting;
use App\Models\User;
use App\Repositories\Contracts\MatchRepositoryInterface;
use App\Repositories\Contracts\OrganizationRepositoryInterface;
use App\Repositories\Contracts\TeamRepositoryInterface;
use App\Repositories\Contracts\TournamentParticipationRepositoryInterface;
use App\Repositories\Contracts\TournamentRepositoryInterface;
use App\Services\OrganizerDashboardService;
use Illuminate\Database\Eloquent\Collection as EloquentCollection;
use Illuminate\Pagination\LengthAwarePaginator;
use Inertia\Testing\AssertableInertia as Assert;
use Mockery;
use Spatie\Permission\Middleware\RoleMiddleware;
use Tests\TestCase;

class OrganizerDashboardTest extends TestCase
{
    public function test_guests_are_redirected_from_organizer_dashboard(): void
    {
        $this->get('/organizer/dashboard')->assertRedirect(route('portal.login', ['role' => 'organizer']));
    }

    public function test_dashboard_service_returns_real_scoped_metrics_without_mock_placeholders(): void
    {
        $organizerId = 42;

        $game = new Game(['name' => 'BGMI']);
        $game->id = 1;

        $openSettings = new TournamentSetting([
            'registration_form_enabled' => true,
            'registration_start'        => now()->subDay(),
            'registration_end'          => now()->addDays(3),
            'allow_substitute'          => true,
        ]);

        $openTournament = new Tournament([
            'name'                 => 'Winter Cup',
            'slug'                 => 'winter-cup-abc123',
            'mode'                 => TournamentMode::Squad,
            'tournament_type'      => TournamentType::BattleRoyale,
            'status'               => TournamentStatus::Published,
            'max_teams'            => 16,
            'max_players_per_team' => 4,
            'created_by'           => $organizerId,
        ]);
        $openTournament->id = 10;
        $openTournament->tournament_teams_count = 6;
        $openTournament->setRelation('settings', $openSettings);
        $openTournament->setRelation('game', $game);
        $openTournament->setRelation('stages', new EloquentCollection());

        $liveTournament = new Tournament([
            'name'                 => 'Pro Series S2',
            'slug'                 => 'pro-series-xyz999',
            'mode'                 => TournamentMode::Squad,
            'tournament_type'      => TournamentType::BattleRoyale,
            'status'               => TournamentStatus::Live,
            'max_teams'            => 20,
            'max_players_per_team' => 4,
            'created_by'           => $organizerId,
        ]);
        $liveTournament->id = 11;
        $liveTournament->tournament_teams_count = 20;
        $liveTournament->setRelation('settings', new TournamentSetting(['registration_form_enabled' => false]));
        $liveTournament->setRelation('game', $game);
        $liveTournament->setRelation('stages', new EloquentCollection());

        $stage = new Stage(['name' => 'Finals']);
        $stage->setRelation('tournament', $liveTournament);
        $round = new Round(['name' => 'Round 1']);
        $round->setRelation('stage', $stage);
        $group = new Group(['name' => 'Lobby A']);
        $group->setRelation('round', $round);

        $liveMatch = new GameMatch([
            'match_number' => 1,
            'name'         => 'Erangel Finale',
            'map'          => 'Erangel',
            'status'       => MatchStatus::Live,
            'scheduled_at' => now(),
        ]);
        $liveMatch->id = 501;
        $liveMatch->teams_count = 16;
        $liveMatch->setRelation('group', $group);

        $pendingRequest = new TournamentParticipationRequest([
            'tournament_id' => 10,
            'reference_code' => 'TX-99AABB',
            'team_name'      => 'Team Nova',
            'short_name'     => 'NOVA',
            'captain_name'   => 'Aarav',
            'captain_email'  => 'aarav@example.com',
            'players'        => [['name' => 'Player1', 'game_uid' => '551122']],
            'status'         => ParticipationRequestStatusEnum::Pending,
        ]);
        $pendingRequest->id = 77;
        $pendingRequest->setRelation('tournament', $openTournament);

        $organization = new Organization([
            'user_id'       => $organizerId,
            'name'          => 'Apex Arena GG',
            'contact_email' => 'ops@apexarena.gg',
            'description'   => '<p>Grassroots BGMI organizer</p>',
            'logo_path'     => 'organization-logos/apex.png',
        ]);
        $organization->setRelation('links', new EloquentCollection([
            new OrganizationLink(['title' => 'Discord', 'url' => 'https://discord.gg/apex']),
        ]));

        $tournamentRepo = Mockery::mock(TournamentRepositoryInterface::class);
        $tournamentRepo->shouldReceive('paginateByUser')
            ->once()
            ->with($organizerId, 5, null, ['settings', 'game', 'stages'])
            ->andReturn(new LengthAwarePaginator([$openTournament, $liveTournament], 2, 5));
        $tournamentRepo->shouldReceive('countByUserGroupedByStatus')
            ->once()
            ->with($organizerId)
            ->andReturn([
                'draft'     => 1,
                'published' => 1,
                'live'      => 1,
                'completed' => 0,
            ]);
        $tournamentRepo->shouldReceive('getByUserWithRegistrationMeta')
            ->once()
            ->with($organizerId)
            ->andReturn(new EloquentCollection([$openTournament, $liveTournament]));

        $teamRepo = Mockery::mock(TeamRepositoryInterface::class);
        $teamRepo->shouldReceive('countTournamentTeamsByOrganizer')
            ->once()
            ->with($organizerId)
            ->andReturn(26);

        $matchRepo = Mockery::mock(MatchRepositoryInterface::class);
        $matchRepo->shouldReceive('countByOrganizerGroupedByStatus')
            ->once()
            ->with($organizerId)
            ->andReturn([
                'scheduled' => 3,
                'live'      => 1,
                'completed' => 4,
                'cancelled' => 0,
            ]);
        $matchRepo->shouldReceive('getActionableByOrganizer')
            ->once()
            ->with($organizerId, 5)
            ->andReturn(new EloquentCollection([$liveMatch]));

        $participationRepo = Mockery::mock(TournamentParticipationRepositoryInterface::class);
        $participationRepo->shouldReceive('countPendingByOrganizer')
            ->once()
            ->with($organizerId)
            ->andReturn(1);
        $participationRepo->shouldReceive('getPendingByOrganizer')
            ->once()
            ->with($organizerId, 5)
            ->andReturn(new EloquentCollection([$pendingRequest]));

        $organizationRepo = Mockery::mock(OrganizationRepositoryInterface::class);
        $organizationRepo->shouldReceive('findByUserId')
            ->once()
            ->with($organizerId)
            ->andReturn($organization);

        $this->app->instance(TournamentRepositoryInterface::class, $tournamentRepo);
        $this->app->instance(TeamRepositoryInterface::class, $teamRepo);
        $this->app->instance(MatchRepositoryInterface::class, $matchRepo);
        $this->app->instance(TournamentParticipationRepositoryInterface::class, $participationRepo);
        $this->app->instance(OrganizationRepositoryInterface::class, $organizationRepo);

        $service = $this->app->make(OrganizerDashboardService::class);
        $overview = $service->getOverview($organizerId);

        $this->assertSame(3, $overview['stats']['totalTournaments']);
        $this->assertSame(2, $overview['stats']['activeTournaments']);
        $this->assertSame(26, $overview['stats']['totalEnrolledTeams']);
        $this->assertSame(1, $overview['stats']['pendingRequestsCount']);
        $this->assertSame(1, $overview['stats']['openRegistrationsCount']);
        $this->assertSame(8, $overview['stats']['matchStats']['total']);
        $this->assertSame(1, $overview['stats']['matchStats']['live']);
        $this->assertSame(3, $overview['stats']['matchStats']['scheduled']);
        $this->assertSame(4, $overview['stats']['matchStats']['completed']);

        $this->assertCount(1, $overview['actionableMatches']);
        $this->assertSame('/organizer/matches/501/live', $overview['actionableMatches'][0]['live_url']);
        $this->assertSame('Pro Series S2', $overview['actionableMatches'][0]['tournament_name']);

        $this->assertCount(1, $overview['openRegistrationTournaments']);
        $this->assertSame('/tournaments/winter-cup-abc123/register', $overview['openRegistrationTournaments'][0]['public_register_url']);
        $this->assertSame(10, $overview['openRegistrationTournaments'][0]['remaining_slots']);

        $this->assertTrue($overview['organizationSummary']['configured']);
        $this->assertSame(100, $overview['organizationSummary']['completionPercent']);
        $this->assertSame(1, $overview['organizationSummary']['linksCount']);
    }

    public function test_organizer_dashboard_renders_inertia_page_with_scoped_props(): void
    {
        $organizer = new User([
            'name'  => 'Org Lead',
            'email' => 'orglead@example.com',
        ]);
        $organizer->id = 99;
        $organizer->setRelation('organization', new Organization(['name' => 'Apex Arena GG']));
        $organizer->setRelation('roles', new EloquentCollection());

        $this->withoutMiddleware(RoleMiddleware::class);

        $tournamentRepo = Mockery::mock(TournamentRepositoryInterface::class);
        $tournamentRepo->shouldReceive('paginateByUser')
            ->once()
            ->andReturn(new LengthAwarePaginator([], 0, 5));
        $tournamentRepo->shouldReceive('countByUserGroupedByStatus')
            ->once()
            ->andReturn(['draft' => 0, 'published' => 0, 'live' => 0, 'completed' => 0]);
        $tournamentRepo->shouldReceive('getByUserWithRegistrationMeta')
            ->once()
            ->andReturn(new EloquentCollection());

        $teamRepo = Mockery::mock(TeamRepositoryInterface::class);
        $teamRepo->shouldReceive('countTournamentTeamsByOrganizer')->once()->andReturn(0);

        $matchRepo = Mockery::mock(MatchRepositoryInterface::class);
        $matchRepo->shouldReceive('countByOrganizerGroupedByStatus')
            ->once()
            ->andReturn(['scheduled' => 0, 'live' => 0, 'completed' => 0, 'cancelled' => 0]);
        $matchRepo->shouldReceive('getActionableByOrganizer')->once()->andReturn(new EloquentCollection());

        $participationRepo = Mockery::mock(TournamentParticipationRepositoryInterface::class);
        $participationRepo->shouldReceive('countPendingByOrganizer')->andReturn(0);
        $participationRepo->shouldReceive('getPendingByOrganizer')->once()->andReturn(new EloquentCollection());

        $organizationRepo = Mockery::mock(OrganizationRepositoryInterface::class);
        $organizationRepo->shouldReceive('findByUserId')->once()->andReturn(null);

        $this->app->instance(TournamentRepositoryInterface::class, $tournamentRepo);
        $this->app->instance(TeamRepositoryInterface::class, $teamRepo);
        $this->app->instance(MatchRepositoryInterface::class, $matchRepo);
        $this->app->instance(TournamentParticipationRepositoryInterface::class, $participationRepo);
        $this->app->instance(OrganizationRepositoryInterface::class, $organizationRepo);

        $response = $this->actingAs($organizer)->get('/organizer/dashboard');

        $response->assertOk()->assertInertia(fn (Assert $page) => $page
            ->component('Organizer/Dashboard')
            ->where('stats.totalTournaments', 0)
            ->where('stats.totalEnrolledTeams', 0)
            ->where('stats.pendingRequestsCount', 0)
            ->where('stats.matchStats.total', 0)
            ->where('organizationSummary.configured', false)
            ->where('organizationSummary.completionPercent', 0)
            ->has('actionableMatches', 0)
            ->has('openRegistrationTournaments', 0)
        );
    }
}

