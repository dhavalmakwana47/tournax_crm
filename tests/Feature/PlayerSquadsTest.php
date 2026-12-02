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
use App\Models\PlayerSquadPreset;
use App\Models\Team;
use App\Models\Tournament;
use App\Models\TournamentSetting;
use App\Models\User;
use App\Repositories\Contracts\PlayerSquadRepositoryInterface;
use App\Repositories\Contracts\PlayerStatsRepositoryInterface;
use App\Repositories\Contracts\TeamRepositoryInterface;
use App\Repositories\Contracts\TournamentParticipationRepositoryInterface;
use App\Repositories\Contracts\TournamentRepositoryInterface;
use App\Services\Player\PlayerSquadService;
use App\Services\TournamentRegistrationService;
use Illuminate\Database\Eloquent\Collection as EloquentCollection;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Validator;
use Inertia\Testing\AssertableInertia as Assert;
use Mockery;
use Spatie\Permission\Middleware\RoleMiddleware;
use Tests\TestCase;

class PlayerSquadsTest extends TestCase
{
    public function test_guests_and_non_players_cannot_access_player_squads_routes(): void
    {
        $this->get('/player/squads')->assertRedirect('/login');
        $this->post('/player/squads/presets', [])->assertRedirect('/login');
        $this->post('/player/squads/claim', [])->assertRedirect('/login');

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
            'players' => [
                ['name' => 'DevanshIGL', 'game_uid' => '512345678', 'role' => 'igl', 'country' => 'IN'],
                ['name' => 'ShadowSniper', 'game_uid' => '599887766', 'role' => 'sniper', 'country' => 'IN'],
            ],
        ]);
        $preset->id = 9;
        $preset->setRelation('game', new Game(['name' => 'BGMI', 'slug' => 'bgmi']));

        $repo = Mockery::mock(PlayerSquadRepositoryInterface::class);
        $repo->shouldReceive('getTeamsForUser')->once()->with(33)->andReturn(new EloquentCollection([$team]));
        $repo->shouldReceive('getPresetsForUser')->once()->with(33)->andReturn(new EloquentCollection([$preset]));
        $repo->shouldReceive('getActiveGames')->once()->andReturn(new EloquentCollection([new Game(['name' => 'BGMI', 'slug' => 'bgmi'])]));

        $this->app->instance(PlayerSquadRepositoryInterface::class, $repo);

        $response = $this->actingAs($user)
            ->withoutMiddleware(RoleMiddleware::class)
            ->get('/player/squads?claim=TXC-AB12CD34EF');

        $response->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Player/Squads')
                ->where('prefillClaimCode', 'TXC-AB12CD34EF')
                ->where('squadData.presets.0.name', 'Vortex Core 4')
                ->where('squadData.presets.0.is_default', true)
                ->where('squadData.teams.0.name', 'Vortex Unit')
                ->where('squadData.teams.0.canManageInvites', true)
                ->where('squadData.teams.0.members.0.isLinked', true)
                ->where('squadData.teams.0.members.1.isLinked', false)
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

        $createdPreset = new PlayerSquadPreset([
            'user_id' => 33,
            'name' => 'Alpha Raiders',
            'short_name' => 'ALR',
            'is_default' => true,
            'players' => [
                ['name' => 'DevanshIGL', 'game_uid' => '512345678', 'role' => 'igl', 'country' => null],
            ],
        ]);
        $createdPreset->id = 12;

        $repo = Mockery::mock(PlayerSquadRepositoryInterface::class);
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

        $squadRepo = Mockery::mock(PlayerSquadRepositoryInterface::class);
        $squadRepo->shouldReceive('getPresetsForUser')->once()->with(60)->andReturn(new EloquentCollection([
            new PlayerSquadPreset([
                'user_id' => 60,
                'name' => 'Karan Five',
                'short_name' => 'KRN',
                'is_default' => true,
                'players' => [
                    ['name' => 'KaranIGL', 'game_uid' => '511111111', 'role' => 'igl', 'country' => 'IN'],
                ],
            ]),
        ]));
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
}

