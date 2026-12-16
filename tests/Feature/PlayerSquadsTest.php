<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\DTOs\Player\ClaimPlayerSlotDTO;
use App\DTOs\Player\SaveSquadPresetDTO;
use App\Enums\PlayerRole;
use App\Enums\PlayerStatus;
use App\Enums\RoleEnum;
use App\Enums\TournamentMode;
use App\Enums\TournamentStatus;
use App\Exceptions\PlayerSlotClaimException;
use App\Http\Requests\Player\SaveSquadPresetRequest;
use App\Models\Game;
use App\Models\Player;
use App\Models\PlayerGameProfile;
use App\Models\PlayerSquadPreset;
use App\Models\PlayerSquadPresetPlayer;
use App\Models\Team;
use App\Models\Tournament;
use App\Models\TournamentSetting;
use App\Models\TournamentTeam;
use App\Models\User;
use App\Repositories\Contracts\PlayerSquadRepositoryInterface;
use App\Repositories\Contracts\PlayerStatsRepositoryInterface;
use App\Repositories\Contracts\TeamRepositoryInterface;
use App\Repositories\Contracts\TournamentParticipationRepositoryInterface;
use App\Repositories\Contracts\TournamentRepositoryInterface;
use App\Repositories\Contracts\UserRepositoryInterface;
use App\Services\Player\PlayerSquadService;
use App\Services\TournamentRegistrationService;
use Illuminate\Database\Eloquent\Collection as EloquentCollection;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\ValidationException;
use Inertia\Testing\AssertableInertia as Assert;
use Mockery;
use Spatie\Permission\Middleware\RoleMiddleware;
use Tests\TestCase;

class PlayerSquadsTest extends TestCase
{
    public function test_guests_and_non_players_cannot_access_player_squads_routes(): void
    {
        $this->get('/player/squads')->assertRedirect(route('portal.login'));
        $this->get('/player/squads?claim=TXC-UCIP5FKV0Q')
            ->assertRedirect(route('portal.login'))
            ->assertSessionHas('url.intended', url('/player/squads?claim=TXC-UCIP5FKV0Q'));
        $this->post('/player/squads/presets', [])->assertRedirect(route('portal.login'));
        $this->post('/player/squads/claim', [])->assertRedirect(route('portal.login'));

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
        $organizer->id = 71;
        $organizer->setRelation('roles', new EloquentCollection());

        $this->actingAs($organizer)->get('/player/squads')->assertForbidden();
        $this->actingAs($organizer)->post('/player/squads/presets', [])->assertForbidden();
    }

    public function test_player_squads_page_renders_teams_presets_and_prefilled_claim_code(): void
    {
        $user = new User(['name' => 'Devansh', 'email' => 'devansh@tournax.test']);
        $user->id = 33;
        $user->setRelation('roles', new EloquentCollection());

        $team = new Team(['name' => 'Vortex Unit', 'short_name' => 'VTX', 'owner_id' => 33]);
        $team->id = 15;

        $captain = new Player([
            'team_id' => 15,
            'user_id' => 33,
            'name' => 'DevanshIGL',
            'game_uid' => '512345678',
            'role' => PlayerRole::IGL,
            'status' => PlayerStatus::Active,
        ]);
        $captain->id = 201;

        $unclaimedTeammate = new Player([
            'team_id' => 15,
            'user_id' => null,
            'name' => 'ShadowSniper',
            'game_uid' => '599887766',
            'role' => PlayerRole::Sniper,
            'status' => PlayerStatus::Active,
            'claim_token' => 'TXC-AB12CD34EF',
        ]);
        $unclaimedTeammate->id = 202;

        $team->setRelation('players', new EloquentCollection([$captain, $unclaimedTeammate]));
        $team->setRelation('tournamentTeams', new EloquentCollection());

        $preset = new PlayerSquadPreset([
            'user_id' => 33,
            'name' => 'Vortex Core 4',
            'short_name' => 'VTX',
            'is_default' => true,
        ]);
        $preset->id = 9;
        $preset->setRelation('game', new Game(['name' => 'BGMI', 'slug' => 'bgmi']));

        $linkedRowUser = new User(['name' => 'Devansh', 'username' => 'devanshop']);
        $linkedRowUser->id = 33;

        $presetPlayer1 = new PlayerSquadPresetPlayer([
            'preset_id' => 9,
            'user_id' => 33,
            'name' => 'DevanshIGL',
            'game_uid' => '512345678',
            'role' => 'igl',
            'country' => 'IN',
            'sort_order' => 0,
        ]);
        $presetPlayer1->setRelation('user', $linkedRowUser);

        $presetPlayer2 = new PlayerSquadPresetPlayer([
            'preset_id' => 9,
            'user_id' => null,
            'name' => 'ShadowSniper',
            'game_uid' => '599887766',
            'role' => 'sniper',
            'country' => 'IN',
            'sort_order' => 1,
        ]);
        $preset->setRelation('players', new EloquentCollection([$presetPlayer1, $presetPlayer2]));

        $repo = Mockery::mock(PlayerSquadRepositoryInterface::class);
        $repo->shouldReceive('getTeamsForUser')->once()->with(33)->andReturn(new EloquentCollection([$team]));
        $repo->shouldReceive('getPresetsForUser')->once()->with(33)->andReturn(new EloquentCollection([$preset]));
        $repo->shouldReceive('getActiveGames')->once()->andReturn(new EloquentCollection([new Game(['name' => 'BGMI', 'slug' => 'bgmi'])]));

        $gameProfile = new PlayerGameProfile([
            'user_id'        => 33,
            'game_id'        => 1,
            'in_game_name'   => 'DevanshIGL',
            'game_uid'       => '512345678',
            'preferred_role' => PlayerRole::IGL,
        ]);
        $gameProfile->id = 4;
        $gameProfile->setRelation('game', new Game(['name' => 'BGMI', 'slug' => 'bgmi']));

        $statsRepo = Mockery::mock(PlayerStatsRepositoryInterface::class);
        $statsRepo->shouldReceive('getGameProfilesForUser')
            ->once()
            ->with(33)
            ->andReturn(new EloquentCollection([$gameProfile]));

        $this->app->instance(PlayerSquadRepositoryInterface::class, $repo);
        $this->app->instance(PlayerStatsRepositoryInterface::class, $statsRepo);

        $response = $this->actingAs($user)
            ->withoutMiddleware(RoleMiddleware::class)
            ->get('/player/squads?claim=TXC-AB12CD34EF');

        $response->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Player/Squads')
                ->where('prefillClaimCode', 'TXC-AB12CD34EF')
                ->where('squadData.presets.0.name', 'Vortex Core 4')
                ->where('squadData.presets.0.is_default', true)
                ->where('squadData.presets.0.players.0.user_id', 33)
                ->where('squadData.presets.0.players.0.username', 'devanshop')
                ->where('squadData.presets.0.players.1.user_id', null)
                ->where('squadData.teams.0.name', 'Vortex Unit')
                ->where('squadData.teams.0.canManageInvites', true)
                ->where('squadData.teams.0.members.0.isLinked', true)
                ->where('squadData.teams.0.members.1.isLinked', false)
                ->where('squadData.gameProfiles.0.in_game_name', 'DevanshIGL')
                ->where('squadData.gameProfiles.0.game_uid', '512345678')
                ->where('squadData.gameProfiles.0.preferred_role', 'igl')
                ->where('squadData.teams.0.members.1.claimToken', 'TXC-AB12CD34EF')
            );
    }

    public function test_save_squad_preset_request_and_store_endpoint_validate_and_persist_preset(): void
    {
        $user = new User(['name' => 'Devansh', 'email' => 'devansh@tournax.test']);
        $user->id = 33;
        $user->setRelation('roles', new EloquentCollection());

        $formRequest = SaveSquadPresetRequest::create('/player/squads/presets', 'POST', [
            'name' => 'Alpha Raiders',
            'short_name' => 'alr',
            'players' => [
                ['name' => 'DevanshIGL', 'game_uid' => '512345678', 'role' => 'igl'],
            ],
            'is_default' => true,
        ]);
        $formRequest->setUserResolver(fn () => $user);

        $rules = array_filter(
            $formRequest->rules(),
            static fn (string $key): bool => $key !== 'game_id',
            ARRAY_FILTER_USE_KEY,
        );
        $validator = Validator::make($formRequest->all(), $rules);
        $this->assertTrue($validator->passes());

        $alphaUidValidator = Validator::make([
            'name'    => 'Alpha Raiders',
            'players' => [
                ['name' => 'DevanshIGL', 'game_uid' => '12345633333333333e', 'role' => 'igl'],
            ],
        ], $rules);
        $this->assertTrue($alphaUidValidator->fails());
        $this->assertArrayHasKey('players.0.game_uid', $alphaUidValidator->errors()->toArray());

        $createdPreset = new PlayerSquadPreset([
            'user_id' => 33,
            'name' => 'Alpha Raiders',
            'short_name' => 'ALR',
            'is_default' => true,
        ]);
        $createdPreset->id = 12;
        $createdPreset->setRelation('players', new EloquentCollection([
            new PlayerSquadPresetPlayer([
                'preset_id' => 12,
                'user_id' => null,
                'name' => 'DevanshIGL',
                'game_uid' => '512345678',
                'role' => 'igl',
                'country' => null,
                'sort_order' => 0,
            ]),
        ]));

        $repo = Mockery::mock(PlayerSquadRepositoryInterface::class);
        $repo->shouldReceive('countPresetsForUser')
            ->once()
            ->with(33)
            ->andReturn(1);
        $repo->shouldReceive('presetNameExistsForUser')
            ->once()
            ->with(33, 'Alpha Raiders', null)
            ->andReturn(false);
        $repo->shouldReceive('createPreset')
            ->once()
            ->with(33, Mockery::on(fn (SaveSquadPresetDTO $dto): bool => $dto->name === 'Alpha Raiders'
                && $dto->shortName === 'ALR'
                && $dto->isDefault === true
                && count($dto->players) === 1))
            ->andReturn($createdPreset);

        $this->app->instance(PlayerSquadRepositoryInterface::class, $repo);

        $this->actingAs($user)
            ->withoutMiddleware(RoleMiddleware::class)
            ->from('/player/squads')
            ->post('/player/squads/presets', $formRequest->all())
            ->assertRedirect('/player/squads')
            ->assertSessionHas('success');
    }

    public function test_claim_slot_links_unclaimed_player_and_rejects_invalid_or_duplicate_claims(): void
    {
        $team = new Team(['name' => 'NightOwls', 'short_name' => 'NTO']);
        $team->id = 21;

        $unclaimedSlot = new Player([
            'team_id' => 21,
            'user_id' => null,
            'name' => 'RogueScout',
            'game_uid' => '555666777',
            'role' => PlayerRole::Scout,
            'claim_token' => 'TXC-CLAIMME99',
        ]);
        $unclaimedSlot->id = 80;
        $unclaimedSlot->setRelation('team', $team);

        $claimedSlot = clone $unclaimedSlot;
        $claimedSlot->user_id = 45;
        $claimedSlot->claim_token = null;
        $claimedSlot->claimed_at = Carbon::now();

        $repo = Mockery::mock(PlayerSquadRepositoryInterface::class);
        $repo->shouldReceive('findByClaimToken')->once()->with('TXC-CLAIMME99')->andReturn($unclaimedSlot);
        $repo->shouldReceive('userAlreadyInTeam')->once()->with(21, 45)->andReturn(false);
        $repo->shouldReceive('claimPlayerSlot')->once()->with($unclaimedSlot, 45)->andReturn($claimedSlot);

        $repo->shouldReceive('findByClaimToken')->once()->with('TXC-BADCODE')->andReturn(null);

        $service = new PlayerSquadService($repo);
        $result = $service->claimSlot(45, new ClaimPlayerSlotDTO('TXC-CLAIMME99'));

        $this->assertSame(45, $result->user_id);
        $this->assertNull($result->claim_token);

        $this->expectException(PlayerSlotClaimException::class);
        $service->claimSlot(45, new ClaimPlayerSlotDTO('TXC-BADCODE'));
    }

    public function test_public_registration_form_receives_saved_lineups_for_logged_in_player(): void
    {
        $playerUser = new class extends User {
            public function hasRole($roles, ?string $guard = null): bool
            {
                return in_array(RoleEnum::Player->value, (array) $roles, true);
            }
        };
        $playerUser->id = 60;
        $playerUser->name = 'Karan';
        $playerUser->email = 'karan@tournax.test';
        $playerUser->setRelation('roles', new EloquentCollection());

        $game = new Game(['name' => 'BGMI', 'slug' => 'bgmi']);
        $game->id = 1;

        $tournament = new Tournament([
            'game_id' => 1,
            'name' => 'BGMI Scrim Night',
            'slug' => 'bgmi-scrim-night',
            'status' => TournamentStatus::Published,
            'mode' => TournamentMode::Squad,
            'max_teams' => 16,
            'max_players_per_team' => 4,
        ]);
        $tournament->id = 200;
        $tournament->tournament_teams_count = 4;
        $tournament->setRelation('game', $game);
        $tournament->setRelation('settings', new TournamentSetting([
            'registration_form_enabled' => true,
            'registration_start' => Carbon::now()->subHour(),
            'registration_end' => Carbon::now()->addDays(2),
        ]));

        $tournamentRepo = Mockery::mock(TournamentRepositoryInterface::class);
        $tournamentRepo->shouldReceive('findPublicRegistrationBySlug')->once()->with('bgmi-scrim-night')->andReturn($tournament);

        $participationRepo = Mockery::mock(TournamentParticipationRepositoryInterface::class);

        $karanPreset = new PlayerSquadPreset([
            'user_id' => 60,
            'name' => 'Karan Five',
            'short_name' => 'KRN',
            'is_default' => true,
        ]);
        $karanPreset->id = 22;
        $karanPreset->setRelation('players', new EloquentCollection([
            new PlayerSquadPresetPlayer([
                'preset_id' => 22,
                'user_id' => 60,
                'name' => 'KaranIGL',
                'game_uid' => '511111111',
                'role' => 'igl',
                'country' => 'IN',
                'sort_order' => 0,
            ]),
        ]));

        $squadRepo = Mockery::mock(PlayerSquadRepositoryInterface::class);
        $squadRepo->shouldReceive('getPresetsForUser')->once()->with(60)->andReturn(new EloquentCollection([$karanPreset]));
        $squadRepo->shouldReceive('getTeamsForUser')->once()->with(60)->andReturn(new EloquentCollection());

        $this->app->instance(TournamentRegistrationService::class, new TournamentRegistrationService(
            $tournamentRepo,
            Mockery::mock(TeamRepositoryInterface::class),
            $participationRepo,
        ));
        $this->app->instance(PlayerSquadRepositoryInterface::class, $squadRepo);

        $statsRepo = Mockery::mock(PlayerStatsRepositoryInterface::class);
        $statsRepo->shouldReceive('getGameProfilesForUser')->once()->with(60)->andReturn(new EloquentCollection());
        $this->app->instance(PlayerStatsRepositoryInterface::class, $statsRepo);

        $this->actingAs($playerUser)
            ->get('/tournaments/bgmi-scrim-night/register')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Tournaments/Register')
                ->has('savedLineups', 1)
                ->where('savedLineups.0.team_name', 'Karan Five')
                ->where('savedLineups.0.short_name', 'KRN')
            );
    }

    public function test_save_squad_preset_request_enforces_team_and_captain_field_limits(): void
    {
        $rules = (new SaveSquadPresetRequest())->rules();

        $tooLongValidator = Validator::make([
            'name'          => str_repeat('A', 41),
            'short_name'    => 'ABCDEFG',
            'captain_name'  => str_repeat('B', 21),
            'captain_email' => str_repeat('a', 93).'@team.gg',
            'captain_phone' => '9876543210abc',
            'players'       => [['name' => 'DevanshIGL', 'game_uid' => '512345678', 'role' => 'igl']],
        ], $rules);

        $this->assertTrue($tooLongValidator->fails());
        $errors = $tooLongValidator->errors()->toArray();
        $this->assertArrayHasKey('name', $errors);
        $this->assertArrayHasKey('short_name', $errors);
        $this->assertArrayHasKey('captain_name', $errors);
        $this->assertArrayHasKey('captain_email', $errors);
        $this->assertArrayHasKey('captain_phone', $errors);

        $phoneOver20DigitsValidator = Validator::make([
            'name'          => 'Alpha Squad',
            'captain_phone' => str_repeat('9', 21),
            'players'       => [['name' => 'DevanshIGL', 'game_uid' => '512345678', 'role' => 'igl']],
        ], $rules);
        $this->assertTrue($phoneOver20DigitsValidator->fails());
        $this->assertArrayHasKey('captain_phone', $phoneOver20DigitsValidator->errors()->toArray());

        $boundaryValidValidator = Validator::make([
            'name'          => str_repeat('A', 20),
            'short_name'    => 'ABCDEF',
            'captain_name'  => str_repeat('B', 20),
            'captain_email' => str_repeat('a', 92).'@team.gg',
            'captain_phone' => str_repeat('9', 20),
            'players'       => [['name' => 'DevanshIGL', 'game_uid' => '512345678', 'role' => 'igl']],
        ], $rules);
        $this->assertTrue($boundaryValidValidator->passes());
    }

    public function test_authenticated_player_can_search_registered_players_with_game_profiles(): void
    {
        $this->get('/player/players/search?q=scout')->assertRedirect(route('portal.login'));

        $playerUser = new class extends User {
            public function hasRole($roles, ?string $guard = null): bool
            {
                return in_array(RoleEnum::Player->value, (array) $roles, true);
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
        $playerUser->id = 60;

        $bgmi = new Game(['name' => 'BGMI', 'slug' => 'bgmi']);
        $bgmi->id = 1;

        $matchedProfile = new PlayerGameProfile([
            'user_id'        => 77,
            'game_id'        => 1,
            'in_game_name'   => 'ScoutOP',
            'game_uid'       => '512349876',
            'preferred_role' => PlayerRole::IGL,
        ]);
        $matchedProfile->setRelation('game', $bgmi);

        $matchedPlayer = new User([
            'name'     => 'Tanmay Singh',
            'username' => 'scoutop',
            'email'    => 'scout@example.com',
        ]);
        $matchedPlayer->id = 77;
        $matchedPlayer->setRelation('gameProfiles', new EloquentCollection([$matchedProfile]));

        $userRepo = Mockery::mock(UserRepositoryInterface::class);
        $userRepo->shouldReceive('searchPlayers')
            ->once()
            ->with('scout')
            ->andReturn(new EloquentCollection([$matchedPlayer]));
        $this->app->instance(UserRepositoryInterface::class, $userRepo);

        $response = $this->actingAs($playerUser)
            ->getJson('/player/players/search?q=scout');

        $response->assertOk()
            ->assertJson([
                'success' => true,
                'data'    => [
                    [
                        'id'            => 77,
                        'name'          => 'Tanmay Singh',
                        'username'      => 'scoutop',
                        'game_profiles' => [
                            [
                                'game_id'        => 1,
                                'game_name'      => 'BGMI',
                                'in_game_name'   => 'ScoutOP',
                                'game_uid'       => '512349876',
                                'preferred_role' => 'igl',
                            ],
                        ],
                    ],
                ],
            ])
            ->assertJsonMissingPath('data.0.email');
    }

    public function test_linked_teammate_on_organizer_team_without_player_igl_can_manage_claim_links(): void
    {
        $organizerCreatedTeam = new Team([
            'name'       => 'iQOO Revenant XSpark',
            'owner_id'   => 999,
            'created_by' => 999,
        ]);
        $organizerCreatedTeam->id = 40;

        $linkedFragger = new Player([
            'team_id'  => 40,
            'user_id'  => 33,
            'name'     => 'Jhon Doie',
            'game_uid' => '511112222',
            'role'     => PlayerRole::Fragger,
            'status'   => PlayerStatus::Active,
        ]);
        $linkedFragger->id = 301;

        $unclaimedTeammate = new Player([
            'team_id'     => 40,
            'user_id'     => null,
            'name'        => 'asf',
            'game_uid'    => '333',
            'role'        => PlayerRole::Fragger,
            'status'      => PlayerStatus::Active,
            'claim_token' => 'TXC-ORGTEAM01',
        ]);
        $unclaimedTeammate->id = 302;

        $organizerCreatedTeam->setRelation('players', new EloquentCollection([$linkedFragger, $unclaimedTeammate]));
        $organizerCreatedTeam->setRelation('tournamentTeams', new EloquentCollection());

        $teamWithIgl = clone $organizerCreatedTeam;
        $linkedIgl = new Player([
            'team_id'  => 40,
            'user_id'  => 88,
            'name'     => 'RealIGL',
            'game_uid' => '544445555',
            'role'     => PlayerRole::IGL,
            'status'   => PlayerStatus::Active,
        ]);
        $linkedIgl->id = 303;
        $teamWithIgl->setRelation('players', new EloquentCollection([$linkedIgl, $linkedFragger, $unclaimedTeammate]));

        $repo = Mockery::mock(PlayerSquadRepositoryInterface::class);
        $repo->shouldReceive('getTeamsForUser')
            ->once()
            ->with(33)
            ->andReturn(new EloquentCollection([$organizerCreatedTeam, $teamWithIgl]));
        $repo->shouldReceive('getPresetsForUser')->once()->with(33)->andReturn(new EloquentCollection());
        $repo->shouldReceive('getActiveGames')->once()->andReturn(new EloquentCollection());

        $service = new PlayerSquadService($repo);
        $payload = $service->buildSquadsPage(33);

        $this->assertTrue($payload['teams'][0]['canManageInvites']);
        $this->assertSame('TXC-ORGTEAM01', $payload['teams'][0]['members'][1]['claimToken']);

        $this->assertFalse($payload['teams'][1]['canManageInvites']);
        $this->assertNull($payload['teams'][1]['members'][2]['claimToken']);
    }

    public function test_duplicate_squad_preset_name_and_duplicate_player_uid_are_rejected(): void
    {
        $repo = Mockery::mock(PlayerSquadRepositoryInterface::class);
        $repo->shouldReceive('countPresetsForUser')
            ->once()
            ->with(33)
            ->andReturn(1);
        $repo->shouldReceive('presetNameExistsForUser')
            ->once()
            ->with(33, 'Vortex Core 4', null)
            ->andReturn(true);
        $repo->shouldNotReceive('createPreset');

        $service = new PlayerSquadService($repo);

        $dto = SaveSquadPresetDTO::fromArray([
            'name'    => 'Vortex Core 4',
            'players' => [
                ['name' => 'DevanshIGL', 'game_uid' => '512345678', 'role' => 'igl'],
            ],
        ]);

        try {
            $service->savePreset(33, $dto);
            $this->fail('Expected ValidationException for duplicate preset name.');
        } catch (ValidationException $e) {
            $this->assertArrayHasKey('name', $e->errors());
        }

        // Duplicate Game UID inside the same preset is also blocked server-side
        $uidRepo = Mockery::mock(PlayerSquadRepositoryInterface::class);
        $uidRepo->shouldReceive('countPresetsForUser')
            ->once()
            ->with(33)
            ->andReturn(1);
        $uidRepo->shouldReceive('presetNameExistsForUser')
            ->once()
            ->with(33, 'Unique Squad', null)
            ->andReturn(false);
        $uidRepo->shouldNotReceive('createPreset');

        $uidService = new PlayerSquadService($uidRepo);
        $dupUidDto = SaveSquadPresetDTO::fromArray([
            'name'    => 'Unique Squad',
            'players' => [
                ['name' => 'PlayerOne', 'game_uid' => '512345678', 'role' => 'igl'],
                ['name' => 'PlayerTwo', 'game_uid' => '512345678', 'role' => 'fragger'],
            ],
        ]);

        try {
            $uidService->savePreset(33, $dupUidDto);
            $this->fail('Expected ValidationException for duplicate player UID in preset.');
        } catch (ValidationException $e) {
            $this->assertArrayHasKey('players.1.game_uid', $e->errors());
        }

        // Updating another preset to a colliding name is also blocked while ignoring self
        $existing = new PlayerSquadPreset(['user_id' => 33, 'name' => 'Old Name']);
        $existing->id = 12;

        $updateRepo = Mockery::mock(PlayerSquadRepositoryInterface::class);
        $updateRepo->shouldReceive('findPresetForUserOrFail')->once()->with(12, 33)->andReturn($existing);
        $updateRepo->shouldReceive('presetNameExistsForUser')->once()->with(33, 'Taken Name', 12)->andReturn(true);
        $updateRepo->shouldNotReceive('updatePreset');

        $updateService = new PlayerSquadService($updateRepo);
        $updateDto = SaveSquadPresetDTO::fromArray([
            'name'    => 'Taken Name',
            'players' => [
                ['name' => 'PlayerOne', 'game_uid' => '512345678', 'role' => 'igl'],
            ],
        ]);

        try {
            $updateService->updatePreset(33, 12, $updateDto);
            $this->fail('Expected ValidationException when updating to duplicate preset name.');
        } catch (ValidationException $e) {
            $this->assertArrayHasKey('name', $e->errors());
        }

        // Duplicate registered player user_id inside the same preset is rejected
        $dupUserRepo = Mockery::mock(PlayerSquadRepositoryInterface::class);
        $dupUserRepo->shouldReceive('countPresetsForUser')
            ->once()
            ->with(33)
            ->andReturn(1);
        $dupUserRepo->shouldReceive('presetNameExistsForUser')
            ->once()
            ->with(33, 'Linked Squad', null)
            ->andReturn(false);
        $dupUserRepo->shouldNotReceive('createPreset');

        $dupUserService = new PlayerSquadService($dupUserRepo);
        $dupUserDto = SaveSquadPresetDTO::fromArray([
            'name'    => 'Linked Squad',
            'players' => [
                ['user_id' => 77, 'name' => 'ScoutOP', 'game_uid' => '512345678', 'role' => 'igl'],
                ['user_id' => 77, 'name' => 'ScoutAlt', 'game_uid' => '599999999', 'role' => 'fragger'],
            ],
        ]);

        $this->assertSame(77, $dupUserDto->players[0]['user_id']);
        $this->assertSame(0, $dupUserDto->players[0]['sort_order']);
        $this->assertSame(1, $dupUserDto->players[1]['sort_order']);
        $this->assertArrayNotHasKey('players', $dupUserDto->toArray());

        try {
            $dupUserService->savePreset(33, $dupUserDto);
            $this->fail('Expected ValidationException for duplicate user_id in preset.');
        } catch (ValidationException $e) {
            $this->assertArrayHasKey('players.1.user_id', $e->errors());
        }
    }

    public function test_player_tournament_teams_page_renders_teams_and_tournament_urls(): void
    {
        $this->get('/player/teams')->assertRedirect(route('portal.login'));

        $playerUser = new User(['name' => 'Jhon Doie', 'email' => 'jhon@tournax.test']);
        $playerUser->id = 33;
        $playerUser->setRelation('roles', new EloquentCollection());

        $game = new Game(['name' => 'BGMI', 'slug' => 'bgmi']);
        $tournament = new Tournament([
            'name'   => 'Chennai Esports Global Championship 2026',
            'slug'   => 'chennai-esports-2026',
            'status' => TournamentStatus::Published,
        ]);
        $tournament->id = 2;
        $tournament->setRelation('game', $game);

        $entry = new TournamentTeam(['tournament_id' => 2, 'team_id' => 15]);
        $entry->setRelation('tournament', $tournament);

        $team = new Team([
            'name'       => 'iQOO Revenant XSpark',
            'short_name' => 'IQRX',
            'owner_id'   => 999,
            'created_by' => 999,
        ]);
        $team->id = 15;

        $linkedMember = new Player([
            'team_id'  => 15,
            'user_id'  => 33,
            'name'     => 'Jhon Doie',
            'game_uid' => '512345678',
            'role'     => PlayerRole::Fragger,
        ]);
        $linkedMember->id = 201;

        $unclaimedMember = new Player([
            'team_id'     => 15,
            'user_id'     => null,
            'name'        => 'asf',
            'game_uid'    => '333',
            'role'        => PlayerRole::Fragger,
            'claim_token' => 'TXC-MEBXJL8G5Z',
        ]);
        $unclaimedMember->id = 202;

        $team->setRelation('players', new EloquentCollection([$linkedMember, $unclaimedMember]));
        $team->setRelation('tournamentTeams', new EloquentCollection([$entry]));

        $repo = Mockery::mock(PlayerSquadRepositoryInterface::class);
        $repo->shouldReceive('getTeamsForUser')
            ->once()
            ->with(33)
            ->andReturn(new EloquentCollection([$team]));
        $this->app->instance(PlayerSquadRepositoryInterface::class, $repo);

        $this->actingAs($playerUser)
            ->withoutMiddleware(RoleMiddleware::class)
            ->get('/player/teams')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Player/Teams')
                ->has('teams', 1)
                ->where('teams.0.name', 'iQOO Revenant XSpark')
                ->where('teams.0.tournaments.0.name', 'Chennai Esports Global Championship 2026')
                ->where('teams.0.tournaments.0.url', '/tournaments/chennai-esports-2026')
                ->where('teams.0.canManageInvites', true)
                ->where('teams.0.members.1.claimToken', 'TXC-MEBXJL8G5Z')
            );
    }

    public function test_player_cannot_save_more_than_five_squad_presets(): void
    {
        $repo = Mockery::mock(PlayerSquadRepositoryInterface::class);
        $repo->shouldReceive('countPresetsForUser')
            ->once()
            ->with(33)
            ->andReturn(PlayerSquadPreset::MAX_PER_USER);
        $repo->shouldNotReceive('createPreset');

        $service = new PlayerSquadService($repo);
        $dto = SaveSquadPresetDTO::fromArray([
            'name'    => 'Sixth Squad',
            'players' => [
                ['name' => 'DevanshIGL', 'game_uid' => '512345678', 'role' => 'igl'],
            ],
        ]);

        try {
            $service->savePreset(33, $dto);
            $this->fail('Expected ValidationException when exceeding 5 squad presets.');
        } catch (ValidationException $e) {
            $this->assertArrayHasKey('name', $e->errors());
        }

        // Updating an existing preset remains allowed even at 5/5 presets
        $existing = new PlayerSquadPreset(['user_id' => 33, 'name' => 'Old Squad']);
        $existing->id = 12;

        $updateRepo = Mockery::mock(PlayerSquadRepositoryInterface::class);
        $updateRepo->shouldReceive('findPresetForUserOrFail')->once()->with(12, 33)->andReturn($existing);
        $updateRepo->shouldReceive('presetNameExistsForUser')->once()->with(33, 'Sixth Squad', 12)->andReturn(false);
        $updateRepo->shouldReceive('updatePreset')->once()->with($existing, $dto)->andReturn($existing);

        $updateService = new PlayerSquadService($updateRepo);
        $updated = $updateService->updatePreset(33, 12, $dto);
        $this->assertSame(12, $updated->id);
    }
}

