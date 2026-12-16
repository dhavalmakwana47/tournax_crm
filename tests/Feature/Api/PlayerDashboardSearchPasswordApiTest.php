<?php

declare(strict_types=1);

namespace Tests\Feature\Api;

use App\DTOs\UpdatePasswordDTO;
use App\Enums\MatchStatus;
use App\Enums\ParticipationRequestStatusEnum;
use App\Enums\PlayerRole;
use App\Enums\PlayerStatus;
use App\Enums\RoleEnum;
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
use App\Repositories\Contracts\TournamentParticipationRepositoryInterface;
use App\Repositories\Contracts\UserRepositoryInterface;
use App\Services\ProfileService;
use Illuminate\Database\Eloquent\Collection as EloquentCollection;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Laravel\Sanctum\Sanctum;
use Mockery;
use Tests\TestCase;

class PlayerDashboardSearchPasswordApiTest extends TestCase
{
    private function fakePlayer(int $id = 42): User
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
        $user->name = 'Aarav';
        $user->email = 'player@tournax.test';
        $user->setRelation('roles', new EloquentCollection);

        return $user;
    }

    public function test_guests_cannot_access_dashboard_search_or_password(): void
    {
        $this->postJson('/api/v1/player/dashboard')->assertUnauthorized();
        $this->postJson('/api/v1/player/players/search', ['q' => 'sc'])->assertUnauthorized();
        $this->postJson('/api/v1/profile/password', [])->assertUnauthorized();
        $this->postJson('/api/v1/player/profile/password', [])->assertUnauthorized();
    }

    public function test_player_can_load_dashboard(): void
    {
        $player = $this->fakePlayer();
        Sanctum::actingAs($player);

        [$rosterEntries, $nextMatch, $joinedTournaments, $standings, $applications] = $this->buildSampleModels(42);

        $dashboardRepo = Mockery::mock(PlayerDashboardRepositoryInterface::class);
        $dashboardRepo->shouldReceive('getPlayerRosterEntries')->once()->with(42)->andReturn($rosterEntries);
        $dashboardRepo->shouldReceive('getPlayerAggregateStats')->once()->with([101], [10])->andReturn([
            'matches_played' => 14,
            'total_kills' => 38,
            'total_damage' => 4250,
            'avg_finish' => 3.5,
        ]);
        $dashboardRepo->shouldReceive('countActiveTournamentsForTeams')->once()->with([10])->andReturn(2);
        $dashboardRepo->shouldReceive('getNextActionableMatch')->once()->with([10])->andReturn($nextMatch);
        $dashboardRepo->shouldReceive('getJoinedTournaments')->once()->with([10])->andReturn($joinedTournaments);
        $dashboardRepo->shouldReceive('getTournamentStandingsForTeams')->once()->with([55], [10])->andReturn($standings);

        $participationRepo = Mockery::mock(TournamentParticipationRepositoryInterface::class);
        $participationRepo->shouldReceive('getByUser')->once()->with(42)->andReturn($applications);

        $gameProfile = new PlayerGameProfile([
            'user_id' => 42,
            'game_id' => 1,
            'in_game_name' => 'AaravIGL',
            'game_uid' => '5123456789',
            'preferred_role' => PlayerRole::IGL,
        ]);
        $gameProfile->id = 7;
        $gameProfile->setRelation('game', new Game(['name' => 'BGMI', 'slug' => 'bgmi']));

        $statsRepo = Mockery::mock(PlayerStatsRepositoryInterface::class);
        $statsRepo->shouldReceive('getGameProfilesForUser')->once()->with(42)->andReturn(new EloquentCollection([$gameProfile]));

        $this->app->instance(PlayerDashboardRepositoryInterface::class, $dashboardRepo);
        $this->app->instance(TournamentParticipationRepositoryInterface::class, $participationRepo);
        $this->app->instance(PlayerStatsRepositoryInterface::class, $statsRepo);

        $this->postJson('/api/v1/player/dashboard', ['tournament_id' => 55])
            ->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonPath('data.kpis.active_tournaments', 2)
            ->assertJsonPath('data.kpis.matches_played', 14)
            ->assertJsonPath('data.kpis.total_kills', 38)
            ->assertJsonPath('data.kpis.avg_finish', 3.5)
            ->assertJsonPath('data.kpis.pending_applications', 1)
            ->assertJsonPath('data.kpis.approved_applications', 1)
            ->assertJsonPath('data.next_match.lobby_group', 'Group Alpha')
            ->assertJsonPath('data.next_match.assigned_slot', 7)
            ->assertJsonPath('data.next_match.map', 'Erangel')
            ->assertJsonPath('data.next_match.tournament.url', '/tournaments/bgmi-winter-series')
            ->assertJsonPath('data.joined_tournaments.0.status_label', 'Live')
            ->assertJsonPath('data.joined_tournaments.0.standing.rank', 2)
            ->assertJsonPath('data.focused_tournament_id', 55)
            ->assertJsonPath('data.focused_tournament.id', 55)
            ->assertJsonPath('data.squads.0.name', 'Apex Phantoms')
            ->assertJsonPath('data.squads.0.members.0.is_current_user', true)
            ->assertJsonPath('data.game_profiles.0.game_uid', '5123456789')
            ->assertJsonCount(2, 'data.recent_applications');
    }

    public function test_player_can_search_registered_players(): void
    {
        $player = $this->fakePlayer();
        Sanctum::actingAs($player);

        $matched = new User([
            'name' => 'Tanmay Singh',
            'username' => 'scoutop',
            'email' => 'scout@example.com',
        ]);
        $matched->id = 77;
        $matched->setRelation('gameProfiles', new EloquentCollection);

        $userRepo = Mockery::mock(UserRepositoryInterface::class);
        $userRepo->shouldReceive('searchPlayers')->once()->with('scout')->andReturn(new EloquentCollection([$matched]));
        $this->app->instance(UserRepositoryInterface::class, $userRepo);

        $this->postJson('/api/v1/player/players/search', ['q' => 'scout'])
            ->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonPath('data.0.id', 77)
            ->assertJsonPath('data.0.name', 'Tanmay Singh')
            ->assertJsonPath('data.0.username', 'scoutop')
            ->assertJsonMissingPath('data.0.email');

        $this->postJson('/api/v1/player/players/search', ['q' => 'a'])
            ->assertStatus(422)
            ->assertJsonValidationErrors(['q']);
    }

    public function test_player_can_set_password_when_none_exists(): void
    {
        $player = $this->fakePlayer();
        $player->password = null;
        Sanctum::actingAs($player);

        $updated = clone $player;
        $updated->password = 'hashed';

        $service = Mockery::mock(ProfileService::class);
        $service->shouldReceive('updatePassword')
            ->once()
            ->with(42, Mockery::on(static fn (UpdatePasswordDTO $dto): bool => $dto->password === 'NewStrong!123'))
            ->andReturn($updated);
        $this->app->instance(ProfileService::class, $service);

        $this->postJson('/api/v1/player/profile/password', [
            'password' => 'NewStrong!123',
            'password_confirmation' => 'NewStrong!123',
        ])
            ->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonPath('data.has_password', true);

        $this->postJson('/api/v1/profile/password', [
            'password' => 'weakpass',
            'password_confirmation' => 'weakpass',
        ])
            ->assertStatus(422)
            ->assertJsonValidationErrors(['password']);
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
