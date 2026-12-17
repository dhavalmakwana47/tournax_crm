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
use App\Notifications\ParticipationRequestReviewedNotification;
use App\Repositories\Contracts\TeamRepositoryInterface;
use App\Repositories\Contracts\TournamentParticipationRepositoryInterface;
use App\Repositories\Contracts\TournamentRepositoryInterface;
use App\Services\TournamentRegistrationService;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Notification;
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
        $participationRepo->shouldReceive('existsByReferenceCode')->once()->andReturn(false);
        $participationRepo->shouldReceive('create')
            ->once()
            ->withArgs(static function (array $attrs): bool {
                return $attrs['tournament_id'] === 55
                    && $attrs['user_id'] === 42
                    && preg_match('/^TX-[A-Z0-9]{6}$/', (string) ($attrs['reference_code'] ?? '')) === 1
                    && $attrs['team_name'] === 'Team Alpha'
                    && $attrs['short_name'] === 'ALPH'
                    && $attrs['status'] === ParticipationRequestStatusEnum::Pending->value
                    && count($attrs['players']) === 2;
            })
            ->andReturn(new TournamentParticipationRequest([
                'tournament_id'  => 55,
                'user_id'        => 42,
                'reference_code' => 'TX-ABC123',
                'team_name'      => 'Team Alpha',
                'short_name'     => 'ALPH',
                'players'        => [['name' => 'P1'], ['name' => 'P2']],
                'status'         => ParticipationRequestStatusEnum::Pending->value,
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
        ], 42);

        $created = $service->submitPublicRequest($lockedTournament, $dto);
        $this->assertSame(42, $created->user_id);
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

    public function test_approve_request_creates_team_and_players_queues_email_and_blocks_when_tournament_full(): void
    {
        Notification::fake();

        $organizer = new User();
        $organizer->id = 99;

        $tournament = $this->makeTournament(TournamentStatus::Published, true, now()->subHour(), now()->addHour(), 2, 1, 2);
        $tournament->created_by = 99;

        $pendingRequest = new TournamentParticipationRequest([
            'tournament_id'  => 55,
            'reference_code' => 'TX-PHNX99',
            'team_name'      => 'Team Phoenix',
            'short_name'     => 'PHNX',
            'country'        => 'IN',
            'captain_name'   => 'Captain',
            'captain_email'  => 'cap@phnx.gg',
            'players'        => [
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

        Notification::assertSentOnDemand(
            ParticipationRequestReviewedNotification::class,
            static function (ParticipationRequestReviewedNotification $notification, array $channels, object $notifiable): bool {
                return $notification instanceof ShouldQueue
                    && in_array('mail', $channels, true)
                    && ($notifiable->routes['mail'] ?? null) === 'cap@phnx.gg'
                    && $notification->status === ParticipationRequestStatusEnum::Approved
                    && $notification->referenceCode === 'TX-PHNX99';
            },
        );

        // Second approval when countRegisteredTeams now returns 2 (== max_teams) must fail
        $this->expectException(ValidationException::class);
        $service->approveRequest($pendingRequest, $organizer);
    }

    public function test_reject_request_queues_email_with_reason_and_status_lookup_hides_private_contact(): void
    {
        Notification::fake();

        $organizer = new User();
        $organizer->id = 99;

        $tournament = $this->makeTournament(TournamentStatus::Published, true, now()->subHour(), now()->addHour(), 16, 0, 4);
        $tournament->created_by = 99;

        $pendingRequest = new TournamentParticipationRequest([
            'tournament_id'  => 55,
            'reference_code' => 'TX-REJECT',
            'team_name'      => 'Team Beta',
            'short_name'     => 'BETA',
            'captain_name'   => 'Rohan',
            'captain_email'  => 'rohan@beta.gg',
            'captain_phone'  => '9999999999',
            'players'        => [['name' => 'P1', 'game_uid' => '555', 'role' => 'igl']],
            'status'         => ParticipationRequestStatusEnum::Pending->value,
        ]);
        $pendingRequest->setRelation('tournament', $tournament);

        $rejectedRequest = new TournamentParticipationRequest([
            'tournament_id'    => 55,
            'reference_code'   => 'TX-REJECT',
            'team_name'        => 'Team Beta',
            'short_name'       => 'BETA',
            'captain_name'     => 'Rohan',
            'captain_email'    => 'rohan@beta.gg',
            'captain_phone'    => '9999999999',
            'players'          => [['name' => 'P1', 'game_uid' => '555', 'role' => 'igl']],
            'status'           => ParticipationRequestStatusEnum::Rejected->value,
            'rejection_reason' => 'Duplicate squad registration.',
        ]);

        $participationRepo = Mockery::mock(TournamentParticipationRepositoryInterface::class);
        $participationRepo->shouldReceive('markReviewed')
            ->once()
            ->with($pendingRequest, ParticipationRequestStatusEnum::Rejected, 99, null, 'Duplicate squad registration.')
            ->andReturn($rejectedRequest);
        $participationRepo->shouldReceive('findByReferenceInTournament')
            ->once()
            ->with(55, 'TX-REJECT')
            ->andReturn($rejectedRequest);
        $participationRepo->shouldReceive('findByReferenceInTournament')
            ->once()
            ->with(55, 'TX-MISSING')
            ->andReturn(null);

        $service = new TournamentRegistrationService(
            Mockery::mock(TournamentRepositoryInterface::class),
            Mockery::mock(TeamRepositoryInterface::class),
            $participationRepo,
        );

        $service->rejectRequest($pendingRequest, $organizer, '  Duplicate squad registration.  ');

        Notification::assertSentOnDemand(
            ParticipationRequestReviewedNotification::class,
            static function (ParticipationRequestReviewedNotification $notification, array $channels, object $notifiable): bool {
                return in_array('mail', $channels, true)
                    && ($notifiable->routes['mail'] ?? null) === 'rohan@beta.gg'
                    && $notification->status === ParticipationRequestStatusEnum::Rejected
                    && $notification->rejectionReason === 'Duplicate squad registration.';
            },
        );

        $found = $service->lookupStatus($tournament, ' tx-reject ');
        $this->assertTrue($found['found']);
        $this->assertSame('TX-REJECT', $found['request']['reference_code']);
        $this->assertSame('rejected', $found['request']['status']);
        $this->assertSame('Duplicate squad registration.', $found['request']['rejection_reason']);
        $this->assertArrayNotHasKey('captain_email', $found['request']);
        $this->assertArrayNotHasKey('captain_phone', $found['request']);

        $missing = $service->lookupStatus($tournament, 'tx-missing');
        $this->assertFalse($missing['found']);
        $this->assertNull($missing['request']);
    }

    public function test_requests_enforce_organizer_authorization_and_public_validation(): void
    {
        $organizer = Mockery::mock(User::class);
        $organizer->shouldReceive('hasRole')->with(RoleEnum::Organizer->value)->andReturn(true);

        $organizer->shouldReceive('hasRole')->with(RoleEnum::Player->value)->andReturn(false);

        $player = Mockery::mock(User::class);
        $player->shouldReceive('hasRole')->with(RoleEnum::Organizer->value)->andReturn(false);
        $player->shouldReceive('hasRole')->with(RoleEnum::Player->value)->andReturn(true);

        $toggleReq = new ToggleTournamentRegistrationRequest();
        $toggleReq->setUserResolver(static fn () => $organizer);
        $this->assertTrue($toggleReq->authorize());

        $toggleReqPlayer = new ToggleTournamentRegistrationRequest();
        $toggleReqPlayer->setUserResolver(static fn () => $player);
        $this->assertFalse($toggleReqPlayer->authorize());

        $reviewReq = new ReviewParticipationRequest();
        $reviewReq->setUserResolver(static fn () => $organizer);
        $this->assertTrue($reviewReq->authorize());

        $publicFormReqGuest = new SubmitPublicParticipationRequest();
        $this->assertFalse($publicFormReqGuest->authorize());

        $publicFormReqOrganizer = new SubmitPublicParticipationRequest();
        $publicFormReqOrganizer->setUserResolver(static fn () => $organizer);
        $this->assertFalse($publicFormReqOrganizer->authorize());

        $publicFormReqPlayer = new SubmitPublicParticipationRequest();
        $publicFormReqPlayer->setUserResolver(static fn () => $player);
        $this->assertTrue($publicFormReqPlayer->authorize());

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
            ->assertRedirect(route('portal.login', ['role' => 'organizer']));
        $this->patch('/organizer/tournaments/1/registration-toggle', ['enabled' => true])
            ->assertRedirect(route('portal.login', ['role' => 'organizer']));
        $this->post('/organizer/participation-requests/approve', ['request_id' => 1])
            ->assertRedirect(route('portal.login', ['role' => 'organizer']));
        $this->post('/organizer/participation-requests/reject', ['request_id' => 1])
            ->assertRedirect(route('portal.login', ['role' => 'organizer']));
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

    public function test_logged_in_player_submission_links_user_id_and_model_relations(): void
    {
        $user = new User();
        $request = new TournamentParticipationRequest();

        $this->assertInstanceOf(\Illuminate\Database\Eloquent\Relations\HasMany::class, $user->participationRequests());
        $this->assertInstanceOf(\Illuminate\Database\Eloquent\Relations\BelongsTo::class, $request->user());
        $this->assertContains('user_id', $request->getFillable());

        $player = new class extends User {
            public function hasRole($roles, ?string $guard = null): bool
            {
                return in_array(RoleEnum::Player->value, (array) $roles, true)
                    || $roles === RoleEnum::Player->value;
            }

            public function hasAnyRole(...$roles): bool
            {
                $flat = is_array($roles[0] ?? null) ? $roles[0] : $roles;

                return in_array(RoleEnum::Player->value, $flat, true);
            }

            public function getRoleNames(): \Illuminate\Support\Collection
            {
                return collect([RoleEnum::Player->value]);
            }
        };
        $player->id = 42;
        $player->name = 'Player One';
        $player->email = 'player@tournax.gg';

        $tournament = $this->makeTournament(TournamentStatus::Published, true, now()->subHour(), now()->addHour(), 16, 0, 2);

        $tournamentRepo = Mockery::mock(TournamentRepositoryInterface::class);
        $tournamentRepo->shouldReceive('findPublicRegistrationBySlug')->with('winter-cup')->andReturn($tournament);
        $tournamentRepo->shouldReceive('lockForRegistration')->with(55)->andReturn($tournament);
        $tournamentRepo->shouldReceive('countRegisteredTeams')->with(55)->andReturn(0);

        $teamRepo = Mockery::mock(TeamRepositoryInterface::class);
        $teamRepo->shouldReceive('existsByNameInTournament')->with('Team Solo', 55)->andReturn(false);
        $teamRepo->shouldReceive('isUserRegisteredInTournament')->with(42, 55)->andReturn(false);

        $participationRepo = Mockery::mock(TournamentParticipationRepositoryInterface::class);
        $participationRepo->shouldReceive('existsPendingTeamName')->with(55, 'Team Solo')->andReturn(false);
        $participationRepo->shouldReceive('existsPendingByUser')->with(55, 42)->andReturn(false);
        $participationRepo->shouldReceive('findConflictingGameUids')->with(55, ['998877'])->andReturn([]);
        $participationRepo->shouldReceive('existsByReferenceCode')->once()->andReturn(false);
        $participationRepo->shouldReceive('create')
            ->once()
            ->withArgs(static fn (array $attrs): bool => $attrs['user_id'] === 42 && $attrs['team_name'] === 'Team Solo')
            ->andReturn(new TournamentParticipationRequest([
                'tournament_id'  => 55,
                'user_id'        => 42,
                'reference_code' => 'TX-PLYR42',
                'team_name'      => 'Team Solo',
                'players'        => [['name' => 'Player One', 'game_uid' => '998877', 'role' => 'igl']],
                'status'         => ParticipationRequestStatusEnum::Pending->value,
            ]));

        DB::shouldReceive('transaction')->andReturnUsing(static fn (callable $cb) => $cb());

        $this->app->instance(TournamentRepositoryInterface::class, $tournamentRepo);
        $this->app->instance(TeamRepositoryInterface::class, $teamRepo);
        $this->app->instance(TournamentParticipationRepositoryInterface::class, $participationRepo);

        $this->actingAs($player)
            ->post('/tournaments/winter-cup/register', [
                'team_name'     => 'Team Solo',
                'captain_name'  => 'Player One',
                'captain_email' => 'player@tournax.gg',
                'players'       => [
                    ['name' => 'Player One', 'game_uid' => '998877', 'role' => 'igl'],
                ],
            ])
            ->assertRedirect(route('tournaments.register', 'winter-cup'))
            ->assertSessionHas('success');
    }

    public function test_guest_and_organizer_cannot_submit_tournament_or_scrim_registration(): void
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
        $organizer->name = 'Org Host';
        $organizer->email = 'host@tournax.gg';

        // Guests attempting to POST registration are redirected to player login
        $this->post('/tournaments/winter-cup/register', ['team_name' => 'Guest Team'])
            ->assertRedirect(route('portal.login', ['role' => 'player']));

        $this->post('/scrims/daily-scrim/register', ['session_id' => 1])
            ->assertRedirect(route('portal.login', ['role' => 'player']));

        // Logged-in organizers attempting to POST tournament or scrim registration are rejected (403)
        $this->actingAs($organizer)
            ->post('/tournaments/winter-cup/register', ['team_name' => 'Org Team'])
            ->assertForbidden();

        $this->actingAs($organizer)
            ->post('/scrims/daily-scrim/register', ['session_id' => 1])
            ->assertForbidden();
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

    public function test_public_participation_request_enforces_team_and_captain_field_limits(): void
    {
        $rules = (new SubmitPublicParticipationRequest())->rules();

        $invalidValidator = Validator::make([
            'team_name'     => str_repeat('T', 21),
            'short_name'    => 'TOOLONG',
            'captain_name'  => str_repeat('C', 21),
            'captain_email' => 'very.long.captain.email@team.gg',
            'captain_phone' => '+919876543210',
            'players'       => [['name' => 'PlayerOne', 'game_uid' => '512345678', 'role' => 'igl']],
        ], $rules);

        $this->assertTrue($invalidValidator->fails());
        $errors = $invalidValidator->errors()->toArray();
        $this->assertArrayHasKey('team_name', $errors);
        $this->assertArrayHasKey('short_name', $errors);
        $this->assertArrayHasKey('captain_name', $errors);
        $this->assertArrayHasKey('captain_email', $errors);
        $this->assertArrayHasKey('captain_phone', $errors);

        $phoneOver20DigitsValidator = Validator::make([
            'team_name'     => 'Team Phoenix',
            'captain_name'  => 'Phoenix IGL',
            'captain_email' => 'captain@phoenix.gg',
            'captain_phone' => str_repeat('8', 21),
            'players'       => [['name' => 'PlayerOne', 'game_uid' => '512345678', 'role' => 'igl']],
        ], $rules);
        $this->assertTrue($phoneOver20DigitsValidator->fails());
        $this->assertArrayHasKey('captain_phone', $phoneOver20DigitsValidator->errors()->toArray());

        $boundaryValidValidator = Validator::make([
            'team_name'     => str_repeat('T', 20),
            'short_name'    => 'PHNX01',
            'captain_name'  => str_repeat('C', 20),
            'captain_email' => 'captain.gg@team-phoenix.gg',
            'captain_phone' => str_repeat('8', 20),
            'players'       => [['name' => 'PlayerOne', 'game_uid' => '512345678', 'role' => 'igl']],
        ], $rules);
        $this->assertTrue($boundaryValidValidator->passes());
    }
}
