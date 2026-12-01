<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\DTOs\Tournament\SubmitParticipationRequestDTO;
use App\Enums\ParticipationRequestStatusEnum;
use App\Enums\RoleEnum;
use App\Enums\TournamentRegistrationStateEnum;
use App\Enums\TournamentStatus;
use App\Enums\TournamentTeamStatus;
use App\Http\Requests\Tournament\ReviewParticipationRequest;
use App\Http\Requests\Tournament\SubmitPublicParticipationRequest;
use App\Http\Requests\Tournament\ToggleTournamentRegistrationRequest;
use App\Models\Player;
use App\Models\Team;
use App\Models\Tournament;
use App\Models\TournamentParticipationRequest;
use App\Models\TournamentSetting;
use App\Models\User;
use App\Repositories\Contracts\TeamRepositoryInterface;
use App\Repositories\Contracts\TournamentParticipationRepositoryInterface;
use App\Repositories\Contracts\TournamentRepositoryInterface;
use App\Services\TournamentRegistrationService;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\ValidationException;
use Mockery;
use Tests\TestCase;

class TournamentParticipationTest extends TestCase
{
    public function test_registration_state_evaluator_enforces_toggle_window_and_max_teams(): void
    {
        $service = $this->makeService();
        $now = now();

        $draft = $this->makeTournament(TournamentStatus::Draft, true, $now->copy()->subHour(), $now->copy()->addHour(), 16, 0);
        $this->assertSame(TournamentRegistrationStateEnum::TournamentClosed, $service->evaluateState($draft, $now));
        $this->assertFalse($service->evaluateState($draft, $now)->isOpen());

        $notConfigured = $this->makeTournament(TournamentStatus::Published, true, null, null, 16, 0);
        $this->assertSame(TournamentRegistrationStateEnum::NotConfigured, $service->evaluateState($notConfigured, $now));
        $this->assertSame('Registration Closed', $service->evaluateState($notConfigured, $now)->publicLabel());

        $deactivated = $this->makeTournament(TournamentStatus::Published, false, $now->copy()->subHour(), $now->copy()->addHour(), 16, 0);
        $this->assertSame(TournamentRegistrationStateEnum::Deactivated, $service->evaluateState($deactivated, $now));
        $this->assertSame('Registration Closed', $service->evaluateState($deactivated, $now)->publicLabel());

        $upcoming = $this->makeTournament(TournamentStatus::Published, true, $now->copy()->addHour(), $now->copy()->addHours(2), 16, 0);
        $this->assertSame(TournamentRegistrationStateEnum::Upcoming, $service->evaluateState($upcoming, $now));
        $this->assertSame('Opens Soon', $service->evaluateState($upcoming, $now)->publicLabel());

        $expired = $this->makeTournament(TournamentStatus::Published, true, $now->copy()->subHours(2), $now->copy()->subHour(), 16, 0);
        $this->assertSame(TournamentRegistrationStateEnum::Expired, $service->evaluateState($expired, $now));
        $this->assertSame('Registration Closed', $service->evaluateState($expired, $now)->publicLabel());

        $full = $this->makeTournament(TournamentStatus::Published, true, $now->copy()->subHour(), $now->copy()->addHour(), 16, 16);
        $this->assertSame(TournamentRegistrationStateEnum::Full, $service->evaluateState($full, $now));
        $this->assertSame('Slots Full', $service->evaluateState($full, $now)->publicLabel());

        $open = $this->makeTournament(TournamentStatus::Published, true, $now->copy()->subHour(), $now->copy()->addHour(), 16, 15);
        $this->assertSame(TournamentRegistrationStateEnum::Open, $service->evaluateState($open, $now));
        $this->assertTrue($service->evaluateState($open, $now)->isOpen());
    }

    public function test_toggle_registration_requires_configured_window_before_activating(): void
    {
        $service = $this->makeService();
        $unconfigured = $this->makeTournament(TournamentStatus::Published, false, null, null, 16, 0);

        $this->expectException(ValidationException::class);
        $service->toggleRegistration($unconfigured, true);
    }

    public function test_submit_public_request_creates_participation_request_and_enforces_limits(): void
    {
        $now = now();
        $lockedTournament = $this->makeTournament(TournamentStatus::Published, true, $now->copy()->subHour(), $now->copy()->addHour(), 16, 2, 2);

        $tournamentRepo = Mockery::mock(TournamentRepositoryInterface::class);
        $tournamentRepo->shouldReceive('lockForRegistration')->with(55)->andReturn($lockedTournament);
        $tournamentRepo->shouldReceive('countRegisteredTeams')->with(55)->andReturn(2);

        $teamRepo = Mockery::mock(TeamRepositoryInterface::class);
        $teamRepo->shouldReceive('existsByNameInTournament')->with('Team Alpha', 55)->andReturn(false);

        $participationRepo = Mockery::mock(TournamentParticipationRepositoryInterface::class);
        $participationRepo->shouldReceive('existsPendingTeamName')->with(55, 'Team Alpha')->andReturn(false);
        $participationRepo->shouldReceive('findConflictingGameUids')->with(55, ['UID1', 'UID2'])->andReturn([]);
        $participationRepo->shouldReceive('create')
            ->once()
            ->withArgs(static function (array $attrs): bool {
                return $attrs['tournament_id'] === 55
                    && $attrs['team_name'] === 'Team Alpha'
                    && $attrs['short_name'] === 'ALPH'
                    && $attrs['status'] === ParticipationRequestStatusEnum::Pending->value
                    && count($attrs['players']) === 2;
            })
            ->andReturn(new TournamentParticipationRequest([
                'tournament_id' => 55,
                'team_name'     => 'Team Alpha',
                'short_name'    => 'ALPH',
                'players'       => [['name' => 'P1'], ['name' => 'P2']],
                'status'        => ParticipationRequestStatusEnum::Pending->value,
            ]));

        DB::shouldReceive('transaction')->andReturnUsing(static fn (callable $cb) => $cb());

        $service = new TournamentRegistrationService($tournamentRepo, $teamRepo, $participationRepo);
        $dto = SubmitParticipationRequestDTO::fromArray([
            'team_name'     => ' Team Alpha ',
            'short_name'    => ' alph ',
            'country'       => 'in',
            'captain_name'  => 'Rohan',
            'captain_email' => 'ROHAN@TEAM.GG',
            'captain_phone' => '9999999999',
            'players'       => [
                ['name' => 'PlayerOne', 'game_uid' => 'UID1', 'role' => 'igl'],
                ['name' => 'PlayerTwo', 'game_uid' => 'UID2', 'role' => 'fragger'],
            ],
        ]);

        $created = $service->submitPublicRequest($lockedTournament, $dto);
        $this->assertSame('Team Alpha', $created->team_name);
        $this->assertSame(ParticipationRequestStatusEnum::Pending, $created->status);

        // Exceeding max_players_per_team (= 2) must throw ValidationException
        $tooManyPlayers = SubmitParticipationRequestDTO::fromArray([
            'team_name'     => 'Team Beta',
            'captain_name'  => 'Captain',
            'captain_email' => 'cap@team.gg',
            'players'       => [
                ['name' => 'P1', 'game_uid' => 'U1', 'role' => 'igl'],
                ['name' => 'P2', 'game_uid' => 'U2', 'role' => 'fragger'],
                ['name' => 'P3', 'game_uid' => 'U3', 'role' => 'support'],
            ],
        ]);

        $this->expectException(ValidationException::class);
        $service->submitPublicRequest($lockedTournament, $tooManyPlayers);
    }

    public function test_approve_request_creates_team_and_players_and_blocks_when_tournament_full(): void
    {
        $organizer = new User();
        $organizer->id = 99;

        $tournament = $this->makeTournament(TournamentStatus::Published, true, now()->subHour(), now()->addHour(), 2, 1, 2);
        $tournament->created_by = 99;

        $pendingRequest = new TournamentParticipationRequest([
            'tournament_id' => 55,
            'team_name'     => 'Team Phoenix',
            'short_name'    => 'PHNX',
            'country'       => 'IN',
            'captain_name'  => 'Captain',
            'captain_email' => 'cap@phnx.gg',
            'players'       => [
                ['name' => 'PhoOne', 'game_uid' => '11111', 'role' => 'igl', 'country' => 'IN'],
                ['name' => 'PhoTwo', 'game_uid' => '22222', 'role' => 'sniper', 'country' => 'IN'],
            ],
            'status' => ParticipationRequestStatusEnum::Pending->value,
        ]);
        $pendingRequest->id = 700;

        $createdTeam = new Team(['name' => 'Team Phoenix', 'short_name' => 'PHNX']);
        $createdTeam->id = 301;

        $tournamentRepo = Mockery::mock(TournamentRepositoryInterface::class);
        $tournamentRepo->shouldReceive('lockForRegistration')->with(55)->andReturn($tournament);
        $tournamentRepo->shouldReceive('countRegisteredTeams')->with(55)->andReturn(1, 2);

        $teamRepo = Mockery::mock(TeamRepositoryInterface::class);
        $teamRepo->shouldReceive('existsByNameInTournament')->with('Team Phoenix', 55)->andReturn(false);
        $teamRepo->shouldReceive('create')->once()->andReturn($createdTeam);
        $teamRepo->shouldReceive('registerToTournament')
            ->once()
            ->with(301, 55, TournamentTeamStatus::Approved);
        $teamRepo->shouldReceive('addPlayer')
            ->twice()
            ->andReturn(new Player());
        $teamRepo->shouldReceive('findWithPlayers')->with(301)->andReturn($createdTeam);

        $participationRepo = Mockery::mock(TournamentParticipationRepositoryInterface::class);
        $participationRepo->shouldReceive('findByIdOrFail')->with(700)->andReturn($pendingRequest);
        $participationRepo->shouldReceive('markReviewed')
            ->once()
            ->with($pendingRequest, ParticipationRequestStatusEnum::Approved, 99, 301)
            ->andReturn($pendingRequest);

        DB::shouldReceive('transaction')->andReturnUsing(static fn (callable $cb) => $cb());

        $service = new TournamentRegistrationService($tournamentRepo, $teamRepo, $participationRepo);
        $resultTeam = $service->approveRequest($pendingRequest, $organizer);

        $this->assertSame(301, $resultTeam->id);

        // Second approval when countRegisteredTeams now returns 2 (== max_teams) must fail
        $this->expectException(ValidationException::class);
        $service->approveRequest($pendingRequest, $organizer);
    }

    public function test_requests_enforce_organizer_authorization_and_public_validation(): void
    {
        $organizer = Mockery::mock(User::class);
        $organizer->shouldReceive('hasRole')->with(RoleEnum::Organizer->value)->andReturn(true);

        $player = Mockery::mock(User::class);
        $player->shouldReceive('hasRole')->with(RoleEnum::Organizer->value)->andReturn(false);

        $toggleReq = new ToggleTournamentRegistrationRequest();
        $toggleReq->setUserResolver(static fn () => $organizer);
        $this->assertTrue($toggleReq->authorize());

        $toggleReqPlayer = new ToggleTournamentRegistrationRequest();
        $toggleReqPlayer->setUserResolver(static fn () => $player);
        $this->assertFalse($toggleReqPlayer->authorize());

        $reviewReq = new ReviewParticipationRequest();
        $reviewReq->setUserResolver(static fn () => $organizer);
        $this->assertTrue($reviewReq->authorize());

        $publicFormReq = new SubmitPublicParticipationRequest();
        $this->assertTrue($publicFormReq->authorize());

        // Honeypot filled must fail validation
        $validator = Validator::make([
            'website'       => 'http://spam.bot',
            'team_name'     => 'Team Bot',
            'captain_name'  => 'Bot',
            'captain_email' => 'bot@spam.test',
            'players'       => [['name' => 'Bot1', 'game_uid' => '999', 'role' => 'igl']],
        ], [
            'website'            => ['nullable', 'max:0'],
            'team_name'          => ['required', 'string', 'min:2', 'max:100'],
            'captain_name'       => ['required', 'string', 'min:2', 'max:100'],
            'captain_email'      => ['required', 'string', 'email:rfc', 'max:150'],
            'players'            => ['required', 'array', 'min:1', 'max:4'],
            'players.*.name'     => ['required', 'string'],
            'players.*.game_uid' => ['required', 'string'],
            'players.*.role'     => ['required', 'string'],
        ]);
        $this->assertTrue($validator->fails());
        $this->assertArrayHasKey('website', $validator->errors()->toArray());
    }

    public function test_organizer_participation_endpoints_require_authentication(): void
    {
        $this->get('/organizer/participation-requests')
            ->assertRedirect('/login');
        $this->patch('/organizer/tournaments/1/registration-toggle', ['enabled' => true])
            ->assertRedirect('/login');
        $this->post('/organizer/participation-requests/approve', ['request_id' => 1])
            ->assertRedirect('/login');
        $this->post('/organizer/participation-requests/reject', ['request_id' => 1])
            ->assertRedirect('/login');
    }

    public function test_authenticated_organizer_can_view_separate_participation_requests_page(): void
    {
        $organizer = new class extends User {
            public function hasRole($roles, ?string $guard = null): bool
            {
                return in_array(RoleEnum::Organizer->value, (array) $roles, true)
                    || $roles === RoleEnum::Organizer->value;
            }

            public function hasAnyRole(...$roles): bool
            {
                $flat = is_array($roles[0] ?? null) ? $roles[0] : $roles;

                return in_array(RoleEnum::Organizer->value, $flat, true);
            }

            public function getRoleNames(): \Illuminate\Support\Collection
            {
                return collect([RoleEnum::Organizer->value]);
            }
        };
        $organizer->id = 77;
        $organizer->name = 'Organiser';
        $organizer->email = 'org@tournax.gg';

        $tournamentRepo = Mockery::mock(TournamentRepositoryInterface::class);
        $tournamentRepo->shouldReceive('getByUserWithRegistrationMeta')
            ->once()
            ->with(77)
            ->andReturn(new \Illuminate\Database\Eloquent\Collection());

        $participationRepo = Mockery::mock(TournamentParticipationRepositoryInterface::class);
        $participationRepo->shouldReceive('getByOrganizer')
            ->once()
            ->with(77, null)
            ->andReturn(new \Illuminate\Database\Eloquent\Collection());

        $this->app->instance(TournamentRepositoryInterface::class, $tournamentRepo);
        $this->app->instance(TournamentParticipationRepositoryInterface::class, $participationRepo);

        $this->actingAs($organizer)
            ->get('/organizer/participation-requests')
            ->assertOk()
            ->assertSee('Organizer\\/ParticipationRequests\\/Index', false);
    }

    private function makeService(): TournamentRegistrationService
    {
        return new TournamentRegistrationService(
            Mockery::mock(TournamentRepositoryInterface::class),
            Mockery::mock(TeamRepositoryInterface::class),
            Mockery::mock(TournamentParticipationRepositoryInterface::class),
        );
    }

    private function makeTournament(
        TournamentStatus $status,
        bool $enabled,
        mixed $regStart,
        mixed $regEnd,
        int $maxTeams,
        int $joinedCount,
        int $maxPlayers = 4,
    ): Tournament {
        $tournament = new Tournament([
            'name'                 => 'Winter Cup',
            'slug'                 => 'winter-cup',
            'status'               => $status->value,
            'max_teams'            => $maxTeams,
            'max_players_per_team' => $maxPlayers,
        ]);
        $tournament->id = 55;
        $tournament->setAttribute('tournament_teams_count', $joinedCount);

        $settings = new TournamentSetting([
            'tournament_id'             => 55,
            'registration_start'        => $regStart,
            'registration_end'          => $regEnd,
            'registration_form_enabled' => $enabled,
        ]);
        $tournament->setRelation('settings', $settings);

        return $tournament;
    }
}
