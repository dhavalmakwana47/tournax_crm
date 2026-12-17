<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Enums\MatchStatus;
use App\Enums\ObsLeaderboardScope;
use App\Models\Game;
use App\Models\GameMatch;
use App\Models\Tournament;
use App\Repositories\Contracts\LiveMatchScoreRepositoryInterface;
use App\Services\LiveLeaderboardService;
use Mockery;
use Tests\TestCase;

class LiveObsOverlayTest extends TestCase
{
    public function test_obs_overlay_returns_404_when_token_invalid(): void
    {
        $repo = Mockery::mock(LiveMatchScoreRepositoryInterface::class);
        $repo->shouldReceive('findTournamentByObsToken')
            ->once()
            ->with('invalid-token')
            ->andReturnNull();
        $repo->shouldReceive('findScrimSeriesByObsToken')
            ->once()
            ->with('invalid-token')
            ->andReturnNull();
        $this->app->instance(LiveMatchScoreRepositoryInterface::class, $repo);

        $response = $this->get('/obs/invalid-token?scope=match&target_id=1');

        $response->assertNotFound();
    }

    public function test_obs_overlay_page_and_data_json_succeed_with_valid_token(): void
    {
        $game = new Game(['name' => 'BGMI']);
        $tournament = new Tournament([
            'name' => 'TournaX BGMI Pro',
            'obs_token' => 'valid_token_123456',
            'max_players_per_team' => 4,
        ]);
        $tournament->id = 7;
        $tournament->setRelation('game', $game);

        $repo = Mockery::mock(LiveMatchScoreRepositoryInterface::class);
        $repo->shouldReceive('findTournamentByObsToken')
            ->twice()
            ->with('valid_token_123456')
            ->andReturn($tournament);
        $this->app->instance(LiveMatchScoreRepositoryInterface::class, $repo);

        $standingsPayload = [
            'tournament_id'   => 7,
            'tournament_name' => 'TournaX BGMI Pro',
            'game_name'       => 'BGMI',
            'scope'           => 'group',
            'scope_label'     => 'Overall · Group A',
            'subtitle'        => 'Qualifiers · Round 1',
            'target_id'       => 11,
            'scope_ids'       => ['group_id' => 11],
            'is_live'         => true,
            'alive_squads'    => 1,
            'total_squads'    => 2,
            'alive_players'   => 4,
            'max_players'     => 4,
            'standings'       => [
                [
                    'team_id'         => 1,
                    'team_name'       => 'GodLike Esports',
                    'team_short_name' => 'GODL',
                    'alive_players'   => 4,
                    'max_players'     => 4,
                    'is_eliminated'   => false,
                    'kills'           => 8,
                    'points'          => 18,
                    'rank'            => 1,
                ],
                [
                    'team_id'         => 2,
                    'team_name'       => 'Team Soul',
                    'team_short_name' => 'SOUL',
                    'alive_players'   => 0,
                    'max_players'     => 4,
                    'is_eliminated'   => true,
                    'kills'           => 4,
                    'points'          => 4,
                    'rank'            => 2,
                ],
            ],
        ];

        $leaderboardService = Mockery::mock(LiveLeaderboardService::class);
        $leaderboardService->shouldReceive('getScopeStandings')
            ->twice()
            ->with($tournament, ObsLeaderboardScope::Group, 11, null)
            ->andReturn($standingsPayload);
        $this->app->instance(LiveLeaderboardService::class, $leaderboardService);

        $pageResponse = $this->get('/obs/valid_token_123456?scope=group&target_id=11&layout=side&side=right');
        $pageResponse->assertOk();

        $jsonResponse = $this->getJson('/obs/valid_token_123456/data?scope=group&target_id=11');
        $jsonResponse->assertOk()
            ->assertJsonPath('is_live', true)
            ->assertJsonPath('standings.0.team_short_name', 'GODL')
            ->assertJsonPath('standings.1.is_eliminated', true);
    }

    public function test_organizer_live_scorer_requires_authentication(): void
    {
        $response = $this->get('/organizer/matches/1/live');

        $response->assertRedirect(route('portal.login', ['role' => 'organizer']));
    }

    public function test_obs_overlay_returns_forbidden_when_targeted_match_is_not_live(): void
    {
        $tournament = new Tournament([
            'name'                 => 'TournaX BGMI Pro',
            'obs_token'            => 'valid_token_123456',
            'max_players_per_team' => 4,
        ]);
        $tournament->id = 7;
        $tournament->setRelation('game', new Game(['name' => 'BGMI']));

        $scheduledMatch = new GameMatch(['group_id' => 11, 'status' => MatchStatus::Scheduled]);
        $scheduledMatch->id = 48;

        $completedMatch = new GameMatch(['group_id' => 11, 'status' => MatchStatus::Completed]);
        $completedMatch->id = 49;

        $repo = Mockery::mock(LiveMatchScoreRepositoryInterface::class);
        $repo->shouldReceive('findTournamentByObsToken')->times(4)->with('valid_token_123456')->andReturn($tournament);
        $repo->shouldReceive('findMatchInTournament')->twice()->with(7, 48)->andReturn($scheduledMatch);
        $repo->shouldReceive('findMatchInTournament')->twice()->with(7, 49)->andReturn($completedMatch);
        $this->app->instance(LiveMatchScoreRepositoryInterface::class, $repo);

        $leaderboardService = Mockery::mock(LiveLeaderboardService::class);
        $leaderboardService->shouldNotReceive('getScopeStandings');
        $this->app->instance(LiveLeaderboardService::class, $leaderboardService);

        // Scheduled match is forbidden for both match scope and aggregate scopes carrying match_id
        $this->get('/obs/valid_token_123456?scope=match&target_id=48')->assertForbidden();
        $this->getJson('/obs/valid_token_123456/data?scope=stage&target_id=5&match_id=48')->assertForbidden();

        // Completed match is also forbidden
        $this->get('/obs/valid_token_123456?scope=tournament&target_id=7&match_id=49')->assertForbidden();
        $this->getJson('/obs/valid_token_123456/data?scope=match&target_id=49')->assertForbidden();
    }

    public function test_obs_overlay_allows_access_when_targeted_match_is_live(): void
    {
        $tournament = new Tournament([
            'name'                 => 'TournaX BGMI Pro',
            'obs_token'            => 'valid_token_123456',
            'max_players_per_team' => 4,
        ]);
        $tournament->id = 7;
        $tournament->setRelation('game', new Game(['name' => 'BGMI']));

        $liveMatch = new GameMatch(['group_id' => 11, 'status' => MatchStatus::Live]);
        $liveMatch->id = 48;

        $repo = Mockery::mock(LiveMatchScoreRepositoryInterface::class);
        $repo->shouldReceive('findTournamentByObsToken')->twice()->with('valid_token_123456')->andReturn($tournament);
        $repo->shouldReceive('findMatchInTournament')->twice()->with(7, 48)->andReturn($liveMatch);
        $this->app->instance(LiveMatchScoreRepositoryInterface::class, $repo);

        $payload = [
            'tournament_id'   => 7,
            'tournament_name' => 'TournaX BGMI Pro',
            'game_name'       => 'BGMI',
            'scope'           => 'stage',
            'scope_label'     => 'Overall · Knockouts',
            'subtitle'        => 'Stage Standings',
            'target_id'       => 5,
            'scope_ids'       => ['stage_id' => 5],
            'is_live'         => true,
            'alive_squads'    => 1,
            'total_squads'    => 1,
            'alive_players'   => 4,
            'max_players'     => 4,
            'standings'       => [],
        ];

        $leaderboardService = Mockery::mock(LiveLeaderboardService::class);
        $leaderboardService->shouldReceive('getScopeStandings')
            ->once()
            ->with($tournament, ObsLeaderboardScope::Match, 48, null)
            ->andReturn($payload);
        $leaderboardService->shouldReceive('getScopeStandings')
            ->once()
            ->with($tournament, ObsLeaderboardScope::Stage, 5, 48)
            ->andReturn($payload);
        $this->app->instance(LiveLeaderboardService::class, $leaderboardService);

        $this->get('/obs/valid_token_123456?scope=match&target_id=48')->assertOk();
        $this->getJson('/obs/valid_token_123456/data?scope=stage&target_id=5&match_id=48')->assertOk();
    }
}
