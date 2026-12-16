<?php

declare(strict_types=1);

namespace Tests\Feature\Api;

use App\Enums\MatchStatus;
use App\Enums\ParticipationRequestStatusEnum;
use App\Enums\RoleEnum;
use App\Enums\TournamentMode;
use App\Enums\TournamentStatus;
use App\Enums\TournamentTeamStatus;
use App\Enums\TournamentType;
use App\Models\Game;
use App\Models\GameMatch;
use App\Models\Group;
use App\Models\Organization;
use App\Models\OrganizationLink;
use App\Models\Player;
use App\Models\Round;
use App\Models\Stage;
use App\Models\Team;
use App\Models\Tournament;
use App\Models\TournamentParticipationRequest;
use App\Models\TournamentSetting;
use App\Models\User;
use App\Repositories\Contracts\MatchRepositoryInterface;
use App\Repositories\Contracts\OrganizationRepositoryInterface;
use App\Repositories\Contracts\TeamRepositoryInterface;
use App\Repositories\Contracts\TournamentParticipationRepositoryInterface;
use App\Repositories\Contracts\TournamentRepositoryInterface;
use Illuminate\Database\Eloquent\Collection as EloquentCollection;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Notification;
use Laravel\Sanctum\Sanctum;
use Mockery;
use Tests\TestCase;

class OrganizerDashboardParticipationApiTest extends TestCase
{
    private function fakeOrganizer(int $id = 42): User
    {
        $user = new class extends User
        {
            public function hasRole($roles, ?string $guard = null): bool
            {
                return in_array(RoleEnum::Organizer->value, (array) $roles, true)
                    || $roles === RoleEnum::Organizer->value;
            }

            public function hasAnyRole(...$roles): bool
            {
                $flat = collect($roles)->flatten()->all();

                return in_array(RoleEnum::Organizer->value, $flat, true);
            }

            public function getRoleNames(): Collection
            {
                return collect([RoleEnum::Organizer->value]);
            }
        };

        $user->id = $id;
        $user->name = 'Org Admin';
        $user->email = 'org@tournax.test';
        $user->setRelation('roles', new EloquentCollection);

        return $user;
    }

    public function test_guests_cannot_access_organizer_dashboard_or_participation_apis(): void
    {
        $this->postJson('/api/v1/organizer/dashboard')->assertUnauthorized();
        $this->postJson('/api/v1/organizer/participation-requests')->assertUnauthorized();
        $this->postJson('/api/v1/organizer/participation-requests/approve', [])->assertUnauthorized();
        $this->postJson('/api/v1/organizer/participation-requests/reject', [])->assertUnauthorized();
    }

    public function test_non_organizer_is_forbidden(): void
    {
        $player = new class extends User
        {
            public function hasRole($roles, ?string $guard = null): bool
            {
                return in_array(RoleEnum::Player->value, (array) $roles, true);
            }

            public function hasAnyRole(...$roles): bool
            {
                return false;
            }

            public function getRoleNames(): Collection
            {
                return collect([RoleEnum::Player->value]);
            }
        };
        $player->id = 9;
        $player->setRelation('roles', new EloquentCollection);

        Sanctum::actingAs($player);

        $this->postJson('/api/v1/organizer/dashboard')
            ->assertForbidden()
            ->assertJsonPath('success', false);
    }

    public function test_organizer_can_load_dashboard(): void
    {
        $organizer = $this->fakeOrganizer();
        Sanctum::actingAs($organizer);

        $game = new Game(['name' => 'BGMI']);
        $game->id = 1;

        $openSettings = new TournamentSetting([
            'registration_form_enabled' => true,
            'registration_start' => now()->subDay(),
            'registration_end' => now()->addDays(3),
            'allow_substitute' => true,
        ]);

        $openTournament = new Tournament([
            'name' => 'Winter Cup',
            'slug' => 'winter-cup-abc123',
            'mode' => TournamentMode::Squad,
            'tournament_type' => TournamentType::BattleRoyale,
            'status' => TournamentStatus::Published,
            'max_teams' => 16,
            'max_players_per_team' => 4,
            'created_by' => 42,
        ]);
        $openTournament->id = 10;
        $openTournament->tournament_teams_count = 6;
        $openTournament->setRelation('settings', $openSettings);
        $openTournament->setRelation('game', $game);
        $openTournament->setRelation('stages', new EloquentCollection);

        $liveTournament = new Tournament([
            'name' => 'Pro Series S2',
            'slug' => 'pro-series-xyz999',
            'mode' => TournamentMode::Squad,
            'tournament_type' => TournamentType::BattleRoyale,
            'status' => TournamentStatus::Live,
            'max_teams' => 20,
            'max_players_per_team' => 4,
            'created_by' => 42,
        ]);
        $liveTournament->id = 11;
        $liveTournament->tournament_teams_count = 20;
        $liveTournament->setRelation('settings', new TournamentSetting(['registration_form_enabled' => false]));
        $liveTournament->setRelation('game', $game);
        $liveTournament->setRelation('stages', new EloquentCollection);

        $stage = new Stage(['name' => 'Finals']);
        $stage->setRelation('tournament', $liveTournament);
        $round = new Round(['name' => 'Round 1']);
        $round->setRelation('stage', $stage);
        $group = new Group(['name' => 'Lobby A']);
        $group->setRelation('round', $round);

        $liveMatch = new GameMatch([
            'match_number' => 1,
            'name' => 'Erangel Finale',
            'map' => 'Erangel',
            'status' => MatchStatus::Live,
            'scheduled_at' => now(),
        ]);
        $liveMatch->id = 501;
        $liveMatch->teams_count = 16;
        $liveMatch->setRelation('group', $group);

        $pendingRequest = new TournamentParticipationRequest([
            'tournament_id' => 10,
            'reference_code' => 'TX-99AABB',
            'team_name' => 'Team Nova',
            'short_name' => 'NOVA',
            'captain_name' => 'Aarav',
            'captain_email' => 'aarav@example.com',
            'players' => [['name' => 'Player1', 'game_uid' => '551122']],
            'status' => ParticipationRequestStatusEnum::Pending,
        ]);
        $pendingRequest->id = 77;
        $pendingRequest->setRelation('tournament', $openTournament);

        $organization = new Organization([
            'user_id' => 42,
            'name' => 'Apex Arena GG',
            'contact_email' => 'ops@apexarena.gg',
            'description' => '<p>Grassroots BGMI organizer</p>',
            'logo_path' => 'organization-logos/apex.png',
        ]);
        $organization->setRelation('links', new EloquentCollection([
            new OrganizationLink(['title' => 'Discord', 'url' => 'https://discord.gg/apex']),
        ]));

        $tournamentRepo = Mockery::mock(TournamentRepositoryInterface::class);
        $tournamentRepo->shouldReceive('paginateByUser')
            ->once()
            ->with(42, 5, null, ['settings', 'game', 'stages'])
            ->andReturn(new LengthAwarePaginator([$openTournament, $liveTournament], 2, 5));
        $tournamentRepo->shouldReceive('countByUserGroupedByStatus')->once()->with(42)->andReturn([
            'draft' => 1,
            'published' => 1,
            'live' => 1,
            'completed' => 0,
        ]);
        $tournamentRepo->shouldReceive('getByUserWithRegistrationMeta')
            ->once()
            ->with(42)
            ->andReturn(new EloquentCollection([$openTournament, $liveTournament]));

        $teamRepo = Mockery::mock(TeamRepositoryInterface::class);
        $teamRepo->shouldReceive('countTournamentTeamsByOrganizer')->once()->with(42)->andReturn(26);

        $matchRepo = Mockery::mock(MatchRepositoryInterface::class);
        $matchRepo->shouldReceive('countByOrganizerGroupedByStatus')->once()->with(42)->andReturn([
            'scheduled' => 3,
            'live' => 1,
            'completed' => 4,
            'cancelled' => 0,
        ]);
        $matchRepo->shouldReceive('getActionableByOrganizer')
            ->once()
            ->with(42, 5)
            ->andReturn(new EloquentCollection([$liveMatch]));

        $participationRepo = Mockery::mock(TournamentParticipationRepositoryInterface::class);
        $participationRepo->shouldReceive('countPendingByOrganizer')->once()->with(42)->andReturn(1);
        $participationRepo->shouldReceive('getPendingByOrganizer')
            ->once()
            ->with(42, 5)
            ->andReturn(new EloquentCollection([$pendingRequest]));

        $organizationRepo = Mockery::mock(OrganizationRepositoryInterface::class);
        $organizationRepo->shouldReceive('findByUserId')->once()->with(42)->andReturn($organization);

        $this->app->instance(TournamentRepositoryInterface::class, $tournamentRepo);
        $this->app->instance(TeamRepositoryInterface::class, $teamRepo);
        $this->app->instance(MatchRepositoryInterface::class, $matchRepo);
        $this->app->instance(TournamentParticipationRepositoryInterface::class, $participationRepo);
        $this->app->instance(OrganizationRepositoryInterface::class, $organizationRepo);

        $this->postJson('/api/v1/organizer/dashboard')
            ->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonPath('data.stats.total_tournaments', 3)
            ->assertJsonPath('data.stats.active_tournaments', 2)
            ->assertJsonPath('data.stats.pending_requests_count', 1)
            ->assertJsonPath('data.stats.match_stats.live', 1)
            ->assertJsonPath('data.pending_requests.0.reference_code', 'TX-99AABB')
            ->assertJsonPath('data.actionable_matches.0.id', 501)
            ->assertJsonPath('data.open_registration_tournaments.0.slug', 'winter-cup-abc123')
            ->assertJsonPath('data.organization_summary.configured', true)
            ->assertJsonPath('data.organization_summary.completion_percent', 100);
    }

    public function test_organizer_can_list_approve_and_reject_participation_requests(): void
    {
        Notification::fake();

        $organizer = $this->fakeOrganizer(99);
        Sanctum::actingAs($organizer);

        $tournament = new Tournament([
            'name' => 'Chennai Open',
            'slug' => 'chennai-open',
            'status' => TournamentStatus::Published,
            'mode' => TournamentMode::Squad,
            'max_teams' => 16,
            'max_players_per_team' => 2,
            'created_by' => 99,
        ]);
        $tournament->id = 55;
        $tournament->tournament_teams_count = 1;
        $tournament->setRelation('settings', new TournamentSetting([
            'registration_form_enabled' => true,
            'registration_start' => now()->subDay(),
            'registration_end' => now()->addDay(),
        ]));
        $tournament->setRelation('game', new Game(['name' => 'BGMI', 'slug' => 'bgmi']));

        $pending = new TournamentParticipationRequest([
            'tournament_id' => 55,
            'reference_code' => 'TX-PHNX99',
            'team_name' => 'Team Phoenix',
            'short_name' => 'PHNX',
            'country' => 'IN',
            'captain_name' => 'Captain',
            'captain_email' => 'cap@phnx.gg',
            'players' => [
                ['name' => 'PhoOne', 'game_uid' => '11111', 'role' => 'igl'],
                ['name' => 'PhoTwo', 'game_uid' => '22222', 'role' => 'sniper'],
            ],
            'status' => ParticipationRequestStatusEnum::Pending,
        ]);
        $pending->id = 700;
        $pending->setRelation('tournament', $tournament);

        $approvedRow = new TournamentParticipationRequest([
            'tournament_id' => 55,
            'reference_code' => 'TX-DONE',
            'team_name' => 'Already In',
            'short_name' => 'AIN',
            'status' => ParticipationRequestStatusEnum::Approved,
        ]);
        $approvedRow->id = 701;
        $approvedRow->setRelation('tournament', $tournament);

        $createdTeam = new Team(['name' => 'Team Phoenix', 'short_name' => 'PHNX']);
        $createdTeam->id = 301;
        $createdTeam->setRelation('players', new EloquentCollection([new Player, new Player]));

        $approvedRequest = clone $pending;
        $approvedRequest->status = ParticipationRequestStatusEnum::Approved;
        $approvedRequest->approved_team_id = 301;
        $approvedRequest->setRelation('approvedTeam', $createdTeam);
        $approvedRequest->setRelation('tournament', $tournament);

        $rejectPending = new TournamentParticipationRequest([
            'tournament_id' => 55,
            'reference_code' => 'TX-REJECT',
            'team_name' => 'Team Beta',
            'short_name' => 'BETA',
            'captain_name' => 'Rohan',
            'captain_email' => 'rohan@beta.gg',
            'players' => [['name' => 'P1', 'game_uid' => '555', 'role' => 'igl']],
            'status' => ParticipationRequestStatusEnum::Pending,
        ]);
        $rejectPending->id = 800;
        $rejectPending->setRelation('tournament', $tournament);

        $rejected = clone $rejectPending;
        $rejected->status = ParticipationRequestStatusEnum::Rejected;
        $rejected->rejection_reason = 'Incomplete roster';
        $rejected->setRelation('tournament', $tournament);

        $tournamentRepo = Mockery::mock(TournamentRepositoryInterface::class);
        $tournamentRepo->shouldReceive('getByUserWithRegistrationMeta')
            ->with(99)
            ->andReturn(new EloquentCollection([$tournament]));
        $tournamentRepo->shouldReceive('lockForRegistration')->with(55)->andReturn($tournament);
        $tournamentRepo->shouldReceive('countRegisteredTeams')->with(55)->andReturn(1);
        $this->app->instance(TournamentRepositoryInterface::class, $tournamentRepo);

        $teamRepo = Mockery::mock(TeamRepositoryInterface::class);
        $teamRepo->shouldReceive('existsByNameInTournament')->with('Team Phoenix', 55)->andReturn(false);
        $teamRepo->shouldReceive('isUserRegisteredInTournament')->andReturn(false)->byDefault();
        $teamRepo->shouldReceive('create')->once()->andReturn($createdTeam);
        $teamRepo->shouldReceive('registerToTournament')->once()->with(301, 55, TournamentTeamStatus::Approved);
        $teamRepo->shouldReceive('addPlayer')->twice()->andReturn(new Player);
        $teamRepo->shouldReceive('findWithPlayers')->with(301)->andReturn($createdTeam);
        $this->app->instance(TeamRepositoryInterface::class, $teamRepo);

        $participationRepo = Mockery::mock(TournamentParticipationRepositoryInterface::class);
        $participationRepo->shouldReceive('getByOrganizer')
            ->with(99, null)
            ->andReturn(new EloquentCollection([$pending, $approvedRow]));
        $participationRepo->shouldReceive('findConflictingGameUids')->andReturn([]);
        $participationRepo->shouldReceive('findByIdOrFail')->with(700)->andReturn($pending, $pending, $approvedRequest);
        $participationRepo->shouldReceive('markReviewed')
            ->once()
            ->with($pending, ParticipationRequestStatusEnum::Approved, 99, 301)
            ->andReturn($approvedRequest);
        $participationRepo->shouldReceive('findByIdOrFail')->with(800)->andReturn($rejectPending);
        $participationRepo->shouldReceive('markReviewed')
            ->once()
            ->with($rejectPending, ParticipationRequestStatusEnum::Rejected, 99, null, 'Incomplete roster')
            ->andReturn($rejected);
        $this->app->instance(TournamentParticipationRepositoryInterface::class, $participationRepo);

        DB::shouldReceive('transaction')->andReturnUsing(static fn (callable $cb) => $cb());

        $list = $this->postJson('/api/v1/organizer/participation-requests', [
            'status' => 'pending',
        ]);
        $list->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonPath('data.counts.pending', 1)
            ->assertJsonPath('data.counts.approved', 1)
            ->assertJsonPath('data.filters.status', 'pending')
            ->assertJsonPath('data.requests.0.reference_code', 'TX-PHNX99')
            ->assertJsonCount(1, 'data.requests');

        $this->postJson('/api/v1/organizer/participation-requests/approve', [
            'request_id' => 700,
        ])
            ->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonPath('data.team.id', 301)
            ->assertJsonPath('data.team.player_count', 2)
            ->assertJsonPath('data.request.status', 'approved');

        $this->postJson('/api/v1/organizer/participation-requests/reject', [
            'request_id' => 800,
            'rejection_reason' => 'Incomplete roster',
        ])
            ->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonPath('data.status', 'rejected')
            ->assertJsonPath('data.rejection_reason', 'Incomplete roster');
    }
}
