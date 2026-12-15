<?php

declare(strict_types=1);

namespace Tests\Feature\Api;

use App\Enums\PlayerRole;
use App\Enums\PlayerStatus;
use App\Enums\RoleEnum;
use App\Enums\TournamentStatus;
use App\Models\Game;
use App\Models\Player;
use App\Models\PlayerSquadPreset;
use App\Models\Team;
use App\Models\Tournament;
use App\Models\TournamentTeam;
use App\Models\User;
use App\Repositories\Contracts\PlayerSquadRepositoryInterface;
use App\Repositories\Contracts\PlayerStatsRepositoryInterface;
use App\Services\Player\PlayerSquadService;
use App\Services\Player\PlayerStatsService;
use Illuminate\Database\Eloquent\Collection as EloquentCollection;
use Illuminate\Support\Collection;
use Laravel\Sanctum\Sanctum;
use Mockery;
use Tests\TestCase;

class PlayerSquadApiTest extends TestCase
{
    private function fakePlayer(int $id = 33): User
    {
        $user = new class extends User
        {
            public function hasRole($roles, ?string $guard = null): bool
            {
                return in_array(RoleEnum::Player->value, (array) $roles, true)
                    || $roles === RoleEnum::Player->value;
            }

            public function hasAnyRole(...$roles): bool
            {
                $flat = collect($roles)->flatten()->all();

                return in_array(RoleEnum::Player->value, $flat, true);
            }

            public function getRoleNames(): Collection
            {
                return collect([RoleEnum::Player->value]);
            }
        };

        $user->id = $id;
        $user->name = 'Devansh';
        $user->email = 'devansh@tournax.test';
        $user->setRelation('roles', new EloquentCollection);

        return $user;
    }

    public function test_guests_cannot_access_squad_apis(): void
    {
        $this->postJson('/api/v1/player/squads')->assertUnauthorized();
        $this->postJson('/api/v1/player/teams')->assertUnauthorized();
        $this->postJson('/api/v1/player/tournament-teams')->assertUnauthorized();
        $this->postJson('/api/v1/player/squads/presets', [])->assertUnauthorized();
        $this->postJson('/api/v1/player/squads/claim', [])->assertUnauthorized();
        $this->postJson('/api/v1/player/squads/claim-token', [])->assertUnauthorized();
    }

    public function test_player_can_load_squads_and_teams(): void
    {
        $player = $this->fakePlayer();
        Sanctum::actingAs($player);

        $game = new Game(['name' => 'BGMI', 'slug' => 'bgmi']);
        $game->id = 7;

        $tournament = new Tournament([
            'name' => 'Winter Cup',
            'slug' => 'winter-cup',
            'status' => TournamentStatus::Published,
        ]);
        $tournament->id = 101;
        $tournament->setRelation('game', $game);

        $entry = new TournamentTeam(['status' => 'approved']);
        $entry->setRelation('tournament', $tournament);

        $member = new Player([
            'name' => 'DevIGL',
            'game_uid' => '1111222233',
            'role' => PlayerRole::IGL,
            'status' => PlayerStatus::Active,
            'user_id' => 33,
            'claim_token' => null,
        ]);
        $member->id = 501;
        $member->setRelation('user', $player);

        $unlinked = new Player([
            'name' => 'OpenSlot',
            'game_uid' => '9999888877',
            'role' => PlayerRole::Fragger,
            'status' => PlayerStatus::Active,
            'user_id' => null,
            'claim_token' => 'TXC-READYCODE1',
        ]);
        $unlinked->id = 502;
        $unlinked->setRelation('user', null);

        $team = new Team([
            'name' => 'Vortex Unit',
            'short_name' => 'VTX',
            'country' => 'IN',
            'owner_id' => 33,
            'created_by' => 33,
        ]);
        $team->id = 15;
        $team->setRelation('players', new EloquentCollection([$member, $unlinked]));
        $team->setRelation('tournamentTeams', new EloquentCollection([$entry]));

        $preset = new PlayerSquadPreset([
            'user_id' => 33,
            'name' => 'Scrim Lineup',
            'short_name' => 'SCR',
            'is_default' => true,
            'game_id' => 7,
        ]);
        $preset->id = 9;
        $preset->setRelation('game', $game);
        $preset->setRelation('players', new EloquentCollection);

        $squadRepo = Mockery::mock(PlayerSquadRepositoryInterface::class);
        $squadRepo->shouldReceive('getTeamsForUser')->with(33)->andReturn(new EloquentCollection([$team]));
        $squadRepo->shouldReceive('getPresetsForUser')->with(33)->andReturn(new EloquentCollection([$preset]));
        $squadRepo->shouldReceive('getActiveGames')->andReturn(new EloquentCollection([$game]));
        $this->app->instance(PlayerSquadRepositoryInterface::class, $squadRepo);

        $statsRepo = Mockery::mock(PlayerStatsRepositoryInterface::class);
        $statsRepo->shouldReceive('getGameProfilesForUser')->with(33)->andReturn(new EloquentCollection);
        $this->app->instance(PlayerStatsRepositoryInterface::class, $statsRepo);
        $this->app->instance(PlayerStatsService::class, new PlayerStatsService($statsRepo));
        $this->app->instance(PlayerSquadService::class, new PlayerSquadService(
            $squadRepo,
            $this->app->make(PlayerStatsService::class),
        ));

        $squads = $this->postJson('/api/v1/player/squads');
        $squads->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonPath('data.teams.0.name', 'Vortex Unit')
            ->assertJsonPath('data.teams.0.short_name', 'VTX')
            ->assertJsonPath('data.teams.0.is_owner', true)
            ->assertJsonPath('data.teams.0.members.1.claim_token', 'TXC-READYCODE1')
            ->assertJsonPath('data.presets.0.name', 'Scrim Lineup')
            ->assertJsonPath('data.max_presets', PlayerSquadPreset::MAX_PER_USER);

        $teams = $this->postJson('/api/v1/player/teams');
        $teams->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonPath('data.summary.teams_count', 1)
            ->assertJsonPath('data.summary.tournament_links', 1)
            ->assertJsonPath('data.summary.linked_members', 1)
            ->assertJsonPath('data.summary.unlinked_members', 1)
            ->assertJsonPath('data.summary.claim_ready_slots', 1)
            ->assertJsonPath('data.teams.0.id', 15)
            ->assertJsonPath('data.teams.0.member_count', 2)
            ->assertJsonPath('data.teams.0.tournaments.0.slug', 'winter-cup')
            ->assertJsonPath('data.teams.0.tournaments.0.url', '/tournaments/winter-cup')
            ->assertJsonPath('data.teams.0.members.1.claim_url', '/player/squads?claim=TXC-READYCODE1');

        $this->postJson('/api/v1/player/tournament-teams')
            ->assertOk()
            ->assertJsonPath('data.summary.teams_count', 1);
    }

    public function test_player_can_create_update_and_delete_preset(): void
    {
        $player = $this->fakePlayer();
        Sanctum::actingAs($player);

        $created = new PlayerSquadPreset([
            'user_id' => 33,
            'name' => 'Main Squad',
            'short_name' => 'MAIN',
            'is_default' => false,
            'game_id' => null,
        ]);
        $created->id = 44;
        $created->setRelation('game', null);
        $created->setRelation('players', new EloquentCollection);

        $updated = new PlayerSquadPreset([
            'user_id' => 33,
            'name' => 'Main Squad V2',
            'short_name' => 'MN2',
            'is_default' => true,
            'game_id' => null,
        ]);
        $updated->id = 44;
        $updated->setRelation('game', null);
        $updated->setRelation('players', new EloquentCollection);

        $squadRepo = Mockery::mock(PlayerSquadRepositoryInterface::class);
        $squadRepo->shouldReceive('countPresetsForUser')->with(33)->andReturn(0);
        $squadRepo->shouldReceive('presetNameExistsForUser')->andReturn(false);
        $squadRepo->shouldReceive('createPreset')->once()->andReturn($created);
        $squadRepo->shouldReceive('findPresetForUserOrFail')->with(44, 33)->andReturn($created);
        $squadRepo->shouldReceive('updatePreset')->once()->andReturn($updated);
        $squadRepo->shouldReceive('deletePreset')->once()->with($created);
        $this->app->instance(PlayerSquadRepositoryInterface::class, $squadRepo);
        $this->app->instance(PlayerSquadService::class, new PlayerSquadService($squadRepo, null));

        $payload = [
            'name' => 'Main Squad',
            'short_name' => 'MAIN',
            'players' => [
                ['name' => 'DevIGL', 'game_uid' => '1111222233', 'role' => PlayerRole::IGL->value],
            ],
        ];

        $this->postJson('/api/v1/player/squads/presets', $payload)
            ->assertCreated()
            ->assertJsonPath('success', true)
            ->assertJsonPath('data.name', 'Main Squad');

        $this->postJson('/api/v1/player/squads/presets/update', array_merge($payload, [
            'preset_id' => 44,
            'name' => 'Main Squad V2',
            'short_name' => 'MN2',
            'is_default' => true,
        ]))
            ->assertOk()
            ->assertJsonPath('data.name', 'Main Squad V2');

        $this->postJson('/api/v1/player/squads/presets/delete', ['preset_id' => 44])
            ->assertOk()
            ->assertJsonPath('success', true);
    }

    public function test_player_can_claim_slot_and_generate_claim_token(): void
    {
        $player = $this->fakePlayer();
        Sanctum::actingAs($player);

        $team = new Team(['name' => 'Vortex Unit', 'short_name' => 'VTX', 'owner_id' => 33, 'created_by' => 33]);
        $team->id = 15;

        $claimed = new Player([
            'name' => 'OpenSlot',
            'game_uid' => '9999888877',
            'role' => PlayerRole::Fragger,
            'user_id' => 33,
            'team_id' => 15,
        ]);
        $claimed->id = 502;
        $claimed->setRelation('team', $team);

        $inviteTarget = new Player([
            'name' => 'InviteMe',
            'game_uid' => '1234567890',
            'role' => PlayerRole::Support,
            'user_id' => null,
            'team_id' => 15,
            'claim_token' => null,
        ]);
        $inviteTarget->id = 503;

        $issued = new Player([
            'name' => 'InviteMe',
            'game_uid' => '1234567890',
            'role' => PlayerRole::Support,
            'user_id' => null,
            'team_id' => 15,
            'claim_token' => 'TXC-NEWINVITE1',
        ]);
        $issued->id = 503;

        $squadRepo = Mockery::mock(PlayerSquadRepositoryInterface::class);
        $squadRepo->shouldReceive('findByClaimToken')->with('TXC-READYCODE1')->andReturn(
            tap(new Player([
                'name' => 'OpenSlot',
                'game_uid' => '9999888877',
                'role' => PlayerRole::Fragger,
                'user_id' => null,
                'team_id' => 15,
            ]), static function (Player $model): void {
                $model->id = 502;
            })
        );
        $squadRepo->shouldReceive('userAlreadyInTeam')->with(15, 33)->andReturn(false);
        $squadRepo->shouldReceive('claimPlayerSlot')->once()->andReturn($claimed);
        $squadRepo->shouldReceive('findTeamForUserOrFail')->with(15, 33)->andReturn($team);
        $team->setRelation('players', new EloquentCollection([
            tap(new Player([
                'name' => 'DevIGL',
                'role' => PlayerRole::IGL,
                'user_id' => 33,
                'team_id' => 15,
            ]), static fn (Player $p) => $p->id = 501),
            $inviteTarget,
        ]));
        $squadRepo->shouldReceive('findPlayerInTeamOrFail')->with(15, 503)->andReturn($inviteTarget);
        $squadRepo->shouldReceive('issueClaimToken')->once()->andReturn($issued);
        $this->app->instance(PlayerSquadRepositoryInterface::class, $squadRepo);
        $this->app->instance(PlayerSquadService::class, new PlayerSquadService($squadRepo, null));

        $this->postJson('/api/v1/player/squads/claim', [
            'claim_token' => 'TXC-READYCODE1',
        ])
            ->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonPath('data.player_id', 502)
            ->assertJsonPath('data.team.name', 'Vortex Unit');

        $this->postJson('/api/v1/player/squads/claim-token', [
            'team_id' => 15,
            'player_id' => 503,
        ])
            ->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonPath('data.claim_token', 'TXC-NEWINVITE1');
    }
}
