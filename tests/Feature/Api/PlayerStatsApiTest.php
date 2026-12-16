<?php

declare(strict_types=1);

namespace Tests\Feature\Api;

use App\DTOs\Player\UpsertGameProfileDTO;
use App\Enums\AwardType;
use App\Enums\PlayerRole;
use App\Enums\RoleEnum;
use App\Enums\TournamentMode;
use App\Enums\TournamentStatus;
use App\Models\Award;
use App\Models\Game;
use App\Models\Player;
use App\Models\PlayerGameProfile;
use App\Models\Team;
use App\Models\Tournament;
use App\Models\TournamentLeaderboard;
use App\Models\User;
use App\Repositories\Contracts\PlayerStatsRepositoryInterface;
use Illuminate\Database\Eloquent\Collection as EloquentCollection;
use Illuminate\Support\Collection;
use Laravel\Sanctum\Sanctum;
use Mockery;
use Tests\TestCase;

class PlayerStatsApiTest extends TestCase
{
    private function fakePlayer(int $id = 18): User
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
        $user->name = 'Rohan';
        $user->email = 'rohan@tournax.test';
        $user->setRelation('roles', new EloquentCollection);

        return $user;
    }

    public function test_guests_cannot_access_stats_apis(): void
    {
        $this->postJson('/api/v1/player/stats')->assertUnauthorized();
        $this->postJson('/api/v1/player/game-profiles', [])->assertUnauthorized();
        $this->postJson('/api/v1/player/game-profiles/delete', [])->assertUnauthorized();
    }

    public function test_player_can_load_stats_page(): void
    {
        $player = $this->fakePlayer();
        Sanctum::actingAs($player);

        $slot = new Player(['team_id' => 25, 'user_id' => 18, 'name' => 'RohanOP', 'game_uid' => '5111222333']);
        $slot->id = 301;

        $game = new Game(['name' => 'BGMI', 'slug' => 'bgmi']);
        $game->id = 1;

        $tournament = new Tournament([
            'game_id' => 1,
            'name' => 'BGMI Masters League',
            'slug' => 'bgmi-masters-league',
            'status' => TournamentStatus::Completed,
            'mode' => TournamentMode::Squad,
        ]);
        $tournament->id = 60;
        $tournament->setRelation('game', $game);
        $tournament->setRelation('settings', null);

        $team = new Team(['name' => 'Apex Squad', 'short_name' => 'APX']);
        $team->id = 25;

        $leaderboardRow = new TournamentLeaderboard([
            'tournament_id' => 60,
            'team_id' => 25,
            'matches' => 12,
            'wins' => 3,
            'kills' => 54,
            'placement_points' => 70,
            'points' => 124,
            'rank' => 2,
        ]);
        $leaderboardRow->setRelation('tournament', $tournament);
        $leaderboardRow->setRelation('team', $team);

        $award = new Award([
            'tournament_id' => 60,
            'team_id' => 25,
            'player_id' => 301,
            'award_type' => AwardType::MVP,
            'value' => '24 Kills',
        ]);
        $award->id = 11;
        $award->setRelation('tournament', $tournament);
        $award->setRelation('team', $team);

        $gameProfile = new PlayerGameProfile([
            'user_id' => 18,
            'game_id' => 1,
            'in_game_name' => 'RohanOP',
            'game_uid' => '5111222333',
            'preferred_role' => PlayerRole::IGL,
        ]);
        $gameProfile->id = 5;
        $gameProfile->setRelation('game', $game);

        $repo = Mockery::mock(PlayerStatsRepositoryInterface::class);
        $repo->shouldReceive('getPlayerSlotsForUser')->once()->with(18)->andReturn(new EloquentCollection([$slot]));
        $repo->shouldReceive('getCareerTelemetry')->once()->with([301], [25])->andReturn([
            'total_matches' => 12,
            'total_kills' => 28,
            'total_damage' => 4120,
            'total_assists' => 9,
            'total_headshots' => 11,
            'chicken_dinners' => 3,
            'avg_placement' => 2.8,
            'mvp_count' => 1,
            'best_tournament_finish' => 2,
        ]);
        $repo->shouldReceive('paginateTournamentBreakdown')
            ->once()
            ->with([25], 1, 10)
            ->andReturn(new \Illuminate\Pagination\LengthAwarePaginator([$leaderboardRow], 1, 10, 1));
        $repo->shouldReceive('paginatePlayerMatchHistory')
            ->once()
            ->with([301], 1, 10)
            ->andReturn(new \Illuminate\Pagination\LengthAwarePaginator([], 0, 10, 1));
        $repo->shouldReceive('paginateAwardsForUser')
            ->once()
            ->with([301], [25], 1, 10)
            ->andReturn(new \Illuminate\Pagination\LengthAwarePaginator([$award], 1, 10, 1));
        $repo->shouldReceive('getGameProfilesForUser')->once()->with(18)->andReturn(new EloquentCollection([$gameProfile]));
        $repo->shouldReceive('getActiveGames')->once()->andReturn(new EloquentCollection([$game]));
        $this->app->instance(PlayerStatsRepositoryInterface::class, $repo);

        $this->postJson('/api/v1/player/stats')
            ->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonPath('data.telemetry.total_kills', 28)
            ->assertJsonPath('data.telemetry.chicken_dinners', 3)
            ->assertJsonPath('data.telemetry.avg_placement', 2.8)
            ->assertJsonPath('data.telemetry.mvp_count', 1)
            ->assertJsonPath('data.telemetry.best_tournament_finish', 2)
            ->assertJsonPath('data.telemetry.kills_per_match', 2.33)
            ->assertJsonPath('data.tournament_breakdown.0.rank', 2)
            ->assertJsonPath('data.tournament_breakdown.0.points', 124)
            ->assertJsonPath('data.tournament_breakdown.0.tournament_url', '/tournaments/bgmi-masters-league')
            ->assertJsonPath('data.awards.0.label', 'Tournament MVP')
            ->assertJsonPath('data.game_profiles.0.game_uid', '5111222333')
            ->assertJsonPath('data.games.0.slug', 'bgmi');
    }

    public function test_player_can_upsert_and_delete_game_profile(): void
    {
        $player = $this->fakePlayer();
        Sanctum::actingAs($player);

        $game = new Game(['name' => 'BGMI', 'slug' => 'bgmi']);
        $game->id = 1;

        $saved = new PlayerGameProfile([
            'user_id' => 18,
            'game_id' => 1,
            'in_game_name' => 'RohanOP',
            'game_uid' => '5111222333',
            'preferred_role' => PlayerRole::IGL,
        ]);
        $saved->id = 9;
        $saved->setRelation('game', $game);

        $repo = Mockery::mock(PlayerStatsRepositoryInterface::class);
        $repo->shouldReceive('upsertGameProfile')
            ->once()
            ->with(18, Mockery::on(static fn (UpsertGameProfileDTO $dto): bool => $dto->gameId === 1
                && $dto->inGameName === 'RohanOP'
                && $dto->gameUid === '5111222333'
                && $dto->preferredRole === 'igl'))
            ->andReturn($saved);
        $repo->shouldReceive('deleteGameProfile')->once()->with(18, 9);
        $this->app->instance(PlayerStatsRepositoryInterface::class, $repo);

        $this->postJson('/api/v1/player/game-profiles', [
            'game_id' => 1,
            'in_game_name' => 'RohanOP',
            'game_uid' => '5111222333',
            'preferred_role' => 'igl',
        ])
            ->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonPath('data.id', 9)
            ->assertJsonPath('data.game_uid', '5111222333')
            ->assertJsonPath('data.game_name', 'BGMI')
            ->assertJsonPath('data.preferred_role', 'igl');

        $this->postJson('/api/v1/player/game-profiles/delete', [
            'profile_id' => 9,
        ])
            ->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonPath('data.profile_id', 9);

        $this->postJson('/api/v1/player/game-profiles', [
            'game_id' => 1,
            'in_game_name' => 'RohanOP',
            'game_uid' => 'abc',
        ])
            ->assertStatus(422)
            ->assertJsonValidationErrors(['game_uid']);
    }
}
