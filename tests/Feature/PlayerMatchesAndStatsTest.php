<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\DTOs\Player\UpsertGameProfileDTO;
use App\Enums\AwardType;
use App\Enums\MatchStatus;
use App\Enums\PlayerRole;
use App\Enums\RoleEnum;
use App\Enums\TournamentMode;
use App\Enums\TournamentStatus;
use App\Http\Requests\Player\UpsertGameProfileRequest;
use App\Models\Award;
use App\Models\Game;
use App\Models\GameMatch;
use App\Models\Group;
use App\Models\GroupLeaderboard;
use App\Models\MatchResult;
use App\Models\Player;
use App\Models\PlayerGameProfile;
use App\Models\PlayerResult;
use App\Models\Round;
use App\Models\Stage;
use App\Models\Team;
use App\Models\Tournament;
use App\Models\TournamentLeaderboard;
use App\Models\User;
use App\Repositories\Contracts\NotificationRepositoryInterface;
use App\Repositories\Contracts\PlayerMatchesRepositoryInterface;
use App\Repositories\Contracts\PlayerStatsRepositoryInterface;
use Illuminate\Database\Eloquent\Collection as EloquentCollection;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\PresenceVerifierInterface;
use Inertia\Testing\AssertableInertia as Assert;
use Mockery;
use Spatie\Permission\Middleware\RoleMiddleware;
use Tests\TestCase;

class PlayerMatchesAndStatsTest extends TestCase
{
    public function test_guests_and_non_players_cannot_access_matches_stats_or_game_profiles(): void
    {
        $this->get('/player/matches')->assertRedirect(route('portal.login'));
        $this->get('/player/stats')->assertRedirect(route('portal.login'));
        $this->post('/player/game-profiles', [])->assertRedirect(route('portal.login'));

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
        $organizer->id = 91;
        $organizer->setRelation('roles', new EloquentCollection());

        $this->actingAs($organizer)->get('/player/matches')->assertForbidden();
        $this->actingAs($organizer)->get('/player/stats')->assertForbidden();
        $this->actingAs($organizer)->post('/player/game-profiles', [])->assertForbidden();
    }

    public function test_player_matches_page_displays_hierarchy_slot_live_badge_and_completed_scorecard(): void
    {
        $user = new User(['name' => 'Rohan', 'email' => 'rohan@tournax.test']);
        $user->id = 18;
        $user->setRelation('roles', new EloquentCollection());

        $game = new Game(['name' => 'BGMI', 'slug' => 'bgmi']);
        $game->id = 1;

        $tournament = new Tournament([
            'game_id' => 1,
            'name' => 'BGMI Masters League',
            'slug' => 'bgmi-masters-league',
            'status' => TournamentStatus::Live,
            'mode' => TournamentMode::Squad,
        ]);
        $tournament->id = 60;
        $tournament->setRelation('game', $game);
        $tournament->setRelation('settings', null);

        $stage = new Stage(['tournament_id' => 60, 'name' => 'Playoffs']);
        $stage->id = 61;
        $stage->setRelation('tournament', $tournament);

        $round = new Round(['stage_id' => 61, 'name' => 'Semifinals']);
        $round->id = 62;
        $round->setRelation('stage', $stage);

        $group = new Group(['round_id' => 62, 'name' => 'Lobby Group B']);
        $group->id = 63;
        $group->setRelation('round', $round);

        $teamLive = new Team(['name' => 'Apex Squad', 'short_name' => 'APX']);
        $teamLive->id = 25;
        $teamLive->setRelation('pivot', (object) ['slot' => 12, 'lane' => 'East']);

        $liveMatch = new GameMatch([
            'group_id' => 63,
            'match_number' => 2,
            'name' => 'Match 2',
            'map' => 'Miramar',
            'status' => MatchStatus::Live,
            'scheduled_at' => Carbon::now()->subMinutes(10),
        ]);
        $liveMatch->id = 701;
        $liveMatch->teams_count = 16;
        $liveMatch->setRelation('group', $group);
        $liveMatch->setRelation('teams', new EloquentCollection([$teamLive]));
        $liveMatch->setRelation('results', new EloquentCollection());
        $liveMatch->setRelation('playerResults', new EloquentCollection());

        $teamDone = clone $teamLive;
        $teamDone->setRelation('pivot', (object) ['slot' => 4, 'lane' => null]);

        $completedResult = new MatchResult([
            'match_id' => 700,
            'team_id' => 25,
            'rank' => 1,
            'placement_points' => 10,
            'kill_points' => 11,
            'bonus_points' => 0,
            'penalty_points' => 0,
            'total_points' => 21,
            'kills' => 11,
        ]);

        $rohanPlayer = new Player([
            'team_id' => 25,
            'user_id' => 18,
            'name' => 'RohanOP',
            'game_uid' => '5111222333',
            'role' => PlayerRole::IGL,
        ]);
        $rohanPlayer->id = 301;

        $playerResult = new PlayerResult([
            'match_id' => 700,
            'team_id' => 25,
            'player_id' => 301,
            'kills' => 6,
            'assists' => 2,
            'damage' => 845,
            'headshots' => 3,
            'revives' => 1,
        ]);
        $playerResult->id = 901;
        $playerResult->setRelation('player', $rohanPlayer);

        $completedMatch = new GameMatch([
            'group_id' => 63,
            'match_number' => 1,
            'name' => 'Match 1',
            'map' => 'Erangel',
            'status' => MatchStatus::Completed,
            'scheduled_at' => Carbon::now()->subHours(2),
        ]);
        $completedMatch->id = 700;
        $completedMatch->teams_count = 16;
        $completedMatch->setRelation('group', $group);
        $completedMatch->setRelation('teams', new EloquentCollection([$teamDone]));
        $completedMatch->setRelation('results', new EloquentCollection([$completedResult]));
        $completedMatch->setRelation('playerResults', new EloquentCollection([$playerResult]));

        $standing = new GroupLeaderboard([
            'group_id' => 63,
            'team_id' => 25,
            'matches' => 1,
            'wins' => 1,
            'kills' => 11,
            'points' => 21,
            'rank' => 1,
        ]);

        $repo = Mockery::mock(PlayerMatchesRepositoryInterface::class);
        $repo->shouldReceive('getTeamIdsForUser')->once()->with(18)->andReturn([25]);
        $repo->shouldReceive('paginateMatchesForTeams')
            ->once()
            ->with([25], 'all', '', 1, 10, null, 'all', null, 'all')
            ->andReturn(new \Illuminate\Pagination\LengthAwarePaginator(
                [$liveMatch, $completedMatch],
                2,
                10,
                1,
            ));
        $repo->shouldReceive('countMatchesByStatusForTeams')
            ->once()
            ->with([25], 'all', null, 'all', '')
            ->andReturn(['live' => 1, 'upcoming' => 0, 'completed' => 1, 'total' => 2]);
        $repo->shouldReceive('getGameOptionsForTeams')->once()->with([25])->andReturn([]);
        $repo->shouldReceive('getGroupStandingsForTeams')->once()->with([63], [25])->andReturn(new EloquentCollection([$standing]));
        $repo->shouldReceive('getTournamentEntriesForTeams')->once()->with([60], [25])->andReturn(new EloquentCollection());

        $this->app->instance(PlayerMatchesRepositoryInterface::class, $repo);

        $this->actingAs($user)
            ->withoutMiddleware(RoleMiddleware::class)
            ->get('/player/matches')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Player/Matches')
                ->where('matchCenter.summary.liveCount', 1)
                ->where('matchCenter.summary.completedCount', 1)
                ->where('matchCenter.pagination.total', 2)
                ->where('matchCenter.pagination.current_page', 1)
                ->where('matchCenter.liveMatches.0.isLive', true)
                ->where('matchCenter.liveMatches.0.hierarchy.stage', 'Playoffs')
                ->where('matchCenter.liveMatches.0.hierarchy.round', 'Semifinals')
                ->where('matchCenter.liveMatches.0.hierarchy.group', 'Lobby Group B')
                ->where('matchCenter.liveMatches.0.team.slot', 12)
                ->where('matchCenter.liveMatches.0.team.lane', 'East')
                ->where('matchCenter.liveMatches.0.groupStanding.rank', 1)
                ->where('matchCenter.completedMatches.0.scorecard.placement', 1)
                ->where('matchCenter.completedMatches.0.scorecard.totalPoints', 21)
                ->where('matchCenter.completedMatches.0.scorecard.players.0.name', 'RohanOP')
                ->where('matchCenter.completedMatches.0.scorecard.players.0.kills', 6)
            );
    }

    public function test_player_stats_page_renders_career_telemetry_breakdown_and_game_profiles(): void
    {
        $user = new User(['name' => 'Rohan', 'email' => 'rohan@tournax.test']);
        $user->id = 18;
        $user->setRelation('roles', new EloquentCollection());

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

        $this->actingAs($user)
            ->withoutMiddleware(RoleMiddleware::class)
            ->get('/player/stats')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Player/Stats')
                ->where('statsData.telemetry.totalKills', 28)
                ->where('statsData.telemetry.chickenDinners', 3)
                ->where('statsData.telemetry.avgPlacement', 2.8)
                ->where('statsData.telemetry.mvpCount', 1)
                ->where('statsData.telemetry.bestTournamentFinish', 2)
                ->where('statsData.tournamentBreakdown.0.rank', 2)
                ->where('statsData.tournamentBreakdown.0.points', 124)
                ->where('statsData.awards.0.label', 'Tournament MVP')
                ->where('statsData.gameProfiles.0.game_uid', '5111222333')
                ->where('statsData.pagination.breakdown.total', 1)
            );
    }

    public function test_player_can_save_default_game_uid_profile(): void
    {
        $user = new User(['name' => 'Rohan', 'email' => 'rohan@tournax.test']);
        $user->id = 18;
        $user->setRelation('roles', new EloquentCollection());

        $formRequest = UpsertGameProfileRequest::create('/player/game-profiles', 'POST', [
            'game_id' => 1,
            'in_game_name' => 'RohanOP',
            'game_uid' => '5111222333',
            'preferred_role' => 'igl',
        ]);
        $rules = array_filter(
            $formRequest->rules(),
            static fn (string $key): bool => $key !== 'game_id',
            ARRAY_FILTER_USE_KEY,
        );
        $this->assertTrue(Validator::make($formRequest->all(), $rules)->passes());
        $this->assertTrue(Validator::make([
            'in_game_name' => 'RohanOP',
            'game_uid'     => str_repeat('5', 18),
        ], $rules)->passes());
        $this->assertTrue(Validator::make([
            'in_game_name' => 'RohanOP',
            'game_uid'     => str_repeat('5', 19),
        ], $rules)->fails());
        $this->assertTrue(Validator::make([
            'in_game_name' => 'RohanOP',
            'game_uid'     => '12345633333333333e',
        ], $rules)->fails());
        $this->assertTrue(Validator::make([
            'in_game_name' => str_repeat('A', 20),
            'game_uid'     => '5111222333',
        ], $rules)->passes());
        $this->assertTrue(Validator::make([
            'in_game_name' => str_repeat('A', 21),
            'game_uid'     => '5111222333',
        ], $rules)->fails());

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
            ->with(18, Mockery::on(fn (UpsertGameProfileDTO $dto): bool => $dto->gameId === 1
                && $dto->inGameName === 'RohanOP'
                && $dto->gameUid === '5111222333'
                && $dto->preferredRole === 'igl'))
            ->andReturn($saved);

        $this->app->instance(PlayerStatsRepositoryInterface::class, $repo);

        $presence = Mockery::mock(PresenceVerifierInterface::class);
        $presence->shouldReceive('getCount')->once()->with('games', 'id', 1, null, null, [])->andReturn(1);
        $this->app->make('validator')->setPresenceVerifier($presence);

        $this->actingAs($user)
            ->withoutMiddleware(RoleMiddleware::class)
            ->from('/player/stats')
            ->post('/player/game-profiles', $formRequest->all())
            ->assertRedirect('/player/stats')
            ->assertSessionHas('success');
    }

    public function test_inertia_shares_live_matches_count_for_authenticated_player_sidebar(): void
    {
        $user = new class extends User {
            public function hasRole($roles, ?string $guard = null): bool
            {
                return in_array(RoleEnum::Player->value, (array) $roles, true);
            }

            public function getRoleNames(): \Illuminate\Support\Collection
            {
                return collect([RoleEnum::Player->value]);
            }

            public function save(array $options = []): bool
            {
                return true;
            }
        };
        $user->id = 18;
        $user->name = 'Rohan';
        $user->email = 'rohan@tournax.test';
        $user->exists = true;

        $notifRepo = Mockery::mock(NotificationRepositoryInterface::class);
        $notifRepo->shouldReceive('countUnreadForUser')->once()->with(18)->andReturn(0);
        $this->app->instance(NotificationRepositoryInterface::class, $notifRepo);

        $matchesRepo = Mockery::mock(PlayerMatchesRepositoryInterface::class);
        $matchesRepo->shouldReceive('getTeamIdsForUser')->once()->with(18)->andReturn([]);
        $matchesRepo->shouldReceive('countLiveMatchesForUser')->once()->with(18)->andReturn(2);
        $this->app->instance(PlayerMatchesRepositoryInterface::class, $matchesRepo);

        $this->actingAs($user)
            ->withoutMiddleware(RoleMiddleware::class)
            ->get('/player/matches')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Player/Matches')
                ->where('auth.user.live_matches_count', 2)
            );
    }
}
