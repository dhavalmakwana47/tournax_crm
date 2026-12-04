<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Enums\ObsLeaderboardScope;
use App\Models\Game;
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
}
