<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\DTOs\LiveMatch\LiveScoreActionDTO;
use App\Enums\MatchStatus;
use App\Enums\ObsLayoutMode;
use App\Enums\ObsLeaderboardScope;
use App\Events\LiveScoreUpdated;
use App\Exceptions\LiveScoreException;
use App\Models\GameMatch;
use App\Models\Group;
use App\Models\LiveMatchScore;
use App\Models\MatchResult;
use App\Models\PointSystem;
use App\Models\PointSystemRule;
use App\Models\Round;
use App\Models\Stage;
use App\Models\Team;
use App\Models\Tournament;
use App\Repositories\Contracts\LiveMatchScoreRepositoryInterface;
use App\Services\LiveLeaderboardService;
use App\Services\LiveMatchScoreService;
use App\Services\MatchResultService;
use Illuminate\Database\Eloquent\Collection as EloquentCollection;
use Mockery;
use Tests\TestCase;

class LiveLeaderboardAndScoringTest extends TestCase
{
    public function test_live_score_updated_event_uses_compact_payload_on_tournament_channel(): void
    {
        $event = new LiveScoreUpdated(
            tournamentId: 12,
            stageId:      34,
            roundId:      56,
            groupId:      78,
            matchId:      90,
            action:       'wipe'
        );

        $channels = $event->broadcastOn();
        $this->assertCount(1, $channels);
        $this->assertSame('obs.tournament.12', $channels[0]->name);
        $this->assertSame('live-score.updated', $event->broadcastAs());

        $payload = $event->broadcastWith();
        $this->assertSame(12, $payload['tournament_id']);
        $this->assertSame(90, $payload['match_id']);
        $this->assertSame('wipe', $payload['action']);
        $this->assertArrayNotHasKey('match_payload', $payload);
        $this->assertLessThan(500, strlen((string) json_encode($payload)));
    }

    public function test_live_score_updated_embeds_compact_match_payload_and_skips_oversized_payload(): void
    {
        $compact = new LiveScoreUpdated(1, 2, 3, 4, 5, 'kill_plus', ['standings' => [['team_id' => 1, 'points' => 10]]]);
        $this->assertArrayHasKey('match_payload', $compact->broadcastWith());

        $oversized = new LiveScoreUpdated(1, 2, 3, 4, 5, 'kill_plus', ['blob' => str_repeat('x', 9500)]);
        $this->assertArrayNotHasKey('match_payload', $oversized->broadcastWith());
    }

    public function test_build_match_live_rows_assigns_points_and_ranks_correctly_without_touching_official_tables(): void
    {
        $repo = Mockery::mock(LiveMatchScoreRepositoryInterface::class);
        $service = new LiveLeaderboardService($repo);

        $pointSystem = new PointSystem(['kill_point' => 1.0, 'status' => true]);
        $rule1 = new PointSystemRule(['placement' => 1, 'placement_points' => 10]);
        $rule2 = new PointSystemRule(['placement' => 2, 'placement_points' => 6]);
        $rule3 = new PointSystemRule(['placement' => 3, 'placement_points' => 5]);
        $pointSystem->setRelation('rules', new EloquentCollection([$rule1, $rule2, $rule3]));

        $group = new Group(['id' => 5, 'name' => 'Group A']);
        $group->setRelation('pointSystems', new EloquentCollection([$pointSystem]));

        $match = new GameMatch(['id' => 10, 'group_id' => 5, 'match_number' => 1, 'status' => MatchStatus::Live]);
        $match->setRelation('group', $group);

        $teamA = new Team(['name' => 'GodLike Esports', 'short_name' => 'GODL']);
        $teamA->id = 1;
        $teamB = new Team(['name' => 'Team Soul', 'short_name' => 'SOUL']);
        $teamB->id = 2;
        $teamC = new Team(['name' => 'Team XSpark', 'short_name' => 'TX']);
        $teamC->id = 3;

        $scoreA = new LiveMatchScore([
            'team_id' => 1, 'kills' => 6, 'alive_players' => 3, 'is_eliminated' => false, 'eliminated_rank' => null,
            'bonus_points' => 0, 'penalty_points' => 0,
        ]);
        $scoreA->setRelation('team', $teamA);

        $scoreB = new LiveMatchScore([
            'team_id' => 2, 'kills' => 5, 'alive_players' => 0, 'is_eliminated' => true, 'eliminated_rank' => 2,
            'bonus_points' => 0, 'penalty_points' => 0,
        ]);
        $scoreB->setRelation('team', $teamB);

        $scoreC = new LiveMatchScore([
            'team_id' => 3, 'kills' => 2, 'alive_players' => 0, 'is_eliminated' => true, 'eliminated_rank' => 3,
            'bonus_points' => 0, 'penalty_points' => 0,
        ]);
        $scoreC->setRelation('team', $teamC);

        // Only 1 alive team left (Team A), so Team A gets provisional #1 WWCD (+10) + 6 kills = 16 pts
        $rows = $service->buildMatchLiveRows($match, collect([$scoreA, $scoreB, $scoreC]), 4);

        $this->assertCount(3, $rows);
        $this->assertSame(1, $rows[0]['team_id']);
        $this->assertSame(16, $rows[0]['points']);
        $this->assertFalse($rows[0]['is_eliminated']);
        $this->assertSame(3, $rows[0]['alive_players']);

        $this->assertSame(2, $rows[1]['team_id']);
        $this->assertSame(11, $rows[1]['points']);
        $this->assertTrue($rows[1]['is_eliminated']);

        $this->assertSame(3, $rows[2]['team_id']);
        $this->assertSame(7, $rows[2]['points']);
        $this->assertTrue($rows[2]['is_eliminated']);
    }

    public function test_obs_scope_enum_covers_all_five_levels(): void
    {
        $this->assertSame(
            ['match', 'group', 'round', 'stage', 'tournament'],
            ObsLeaderboardScope::values()
        );
        $this->assertSame(
            ['side', 'side_pro', 'table', 'table_pro'],
            ObsLayoutMode::values()
        );
    }

    public function test_last_surviving_team_cannot_be_wiped(): void
    {
        $tournament = new Tournament(['max_players_per_team' => 4]);
        $tournament->id = 1;
        $stage = new Stage(['tournament_id' => 1]);
        $stage->setRelation('tournament', $tournament);
        $round = new Round(['stage_id' => 1]);
        $round->setRelation('stage', $stage);
        $group = new Group(['round_id' => 1]);
        $group->setRelation('round', $round);

        $match = new GameMatch(['group_id' => 1, 'status' => MatchStatus::Live]);
        $match->id = 10;
        $match->setRelation('group', $group);

        $winner = new LiveMatchScore(['team_id' => 1, 'alive_players' => 2, 'is_eliminated' => false]);
        $eliminated = new LiveMatchScore(['team_id' => 2, 'alive_players' => 0, 'is_eliminated' => true, 'eliminated_rank' => 2]);

        $repo = Mockery::mock(LiveMatchScoreRepositoryInterface::class);
        $repo->shouldReceive('findMatchWithContext')->once()->with(10)->andReturn($match);
        $repo->shouldReceive('getByMatch')->once()->with(10)->andReturn(new EloquentCollection([$winner, $eliminated]));

        $lbService = Mockery::mock(LiveLeaderboardService::class);
        $mrService = Mockery::mock(MatchResultService::class);
        $service   = new LiveMatchScoreService($repo, $lbService, $mrService);

        $this->expectException(LiveScoreException::class);
        $this->expectExceptionMessage('last remaining squad');

        $service->applyAction(LiveScoreActionDTO::fromArray(['team_id' => 1, 'action' => 'wipe'], 10, 1));
    }

    public function test_load_submitted_results_maps_rank_and_kills_into_live_scores(): void
    {
        $tournament = new Tournament(['name' => 'Pro Series', 'max_players_per_team' => 4]);
        $tournament->id = 1;
        $stage = new Stage(['tournament_id' => 1]);
        $stage->setRelation('tournament', $tournament);
        $round = new Round(['stage_id' => 1]);
        $round->setRelation('stage', $stage);
        $group = new Group(['round_id' => 1]);
        $group->setRelation('round', $round);

        $match = new GameMatch(['group_id' => 1, 'status' => MatchStatus::Completed]);
        $match->id = 10;
        $match->setRelation('group', $group);

        $res1 = new MatchResult(['match_id' => 10, 'team_id' => 1, 'rank' => 1, 'kills' => 9, 'bonus_points' => 0, 'penalty_points' => 0]);
        $res2 = new MatchResult(['match_id' => 10, 'team_id' => 2, 'rank' => 2, 'kills' => 4, 'bonus_points' => 1, 'penalty_points' => 0]);

        $repo = Mockery::mock(LiveMatchScoreRepositoryInterface::class);
        $repo->shouldReceive('findMatchWithContext')->once()->with(10)->andReturn($match);
        $repo->shouldReceive('getCompletedMatchResults')->once()->with(10)->andReturn(new EloquentCollection([$res1, $res2]));
        $repo->shouldReceive('upsertRowsForMatch')->once()->with(Mockery::on(function (array $rows): bool {
            return count($rows) === 2
                && $rows[0]['team_id'] === 1 && $rows[0]['is_eliminated'] === false && $rows[0]['alive_players'] === 4 && $rows[0]['kills'] === 9
                && $rows[1]['team_id'] === 2 && $rows[1]['is_eliminated'] === true && $rows[1]['eliminated_rank'] === 2 && $rows[1]['alive_players'] === 0 && $rows[1]['bonus_points'] === 1;
        }));
        $repo->shouldReceive('getByMatch')->once()->with(10)->andReturn(new EloquentCollection());

        $lbService = Mockery::mock(LiveLeaderboardService::class);
        $lbService->shouldReceive('getScopeStandings')->once()->andReturn(['standings' => []]);
        $mrService = Mockery::mock(MatchResultService::class);

        $service = new LiveMatchScoreService($repo, $lbService, $mrService);
        $result = $service->loadSubmittedResults(10, 5);

        $this->assertArrayHasKey('live_scores', $result);
        $this->assertArrayHasKey('preview', $result);
    }

    public function test_stage_scope_separates_cumulative_kills_from_chosen_match_kills(): void
    {
        $tournament = new Tournament(['name' => 'Pro Series', 'max_players_per_team' => 4]);
        $tournament->id = 1;
        $stage = new Stage(['id' => 5, 'tournament_id' => 1, 'name' => 'Finals']);

        $team = new Team(['name' => 'GodLike Esports', 'short_name' => 'GODL']);
        $team->id = 1;

        $completedAgg = (object) [
            'team_id'          => 1,
            'team_name'        => 'GodLike Esports',
            'team_short_name'  => 'GODL',
            'team_logo'        => null,
            'matches'          => 2,
            'wins'             => 1,
            'kills'            => 18,
            'placement_points' => 16,
            'points'           => 34,
        ];

        $chosenMatchRes = new MatchResult(['match_id' => 99, 'team_id' => 1, 'rank' => 2, 'kills' => 3]);

        $repo = Mockery::mock(LiveMatchScoreRepositoryInterface::class);
        $repo->shouldReceive('findStageInTournament')->once()->with(1, 5)->andReturn($stage);
        $repo->shouldReceive('getTeamsInScope')->once()->andReturn(new EloquentCollection([$team]));
        $repo->shouldReceive('getCompletedResultsForScope')->once()->andReturn(collect([$completedAgg]));
        $repo->shouldReceive('getLiveMatchesForScope')->once()->andReturn(new EloquentCollection());
        $repo->shouldReceive('getCompletedMatchResults')->once()->with(99)->andReturn(new EloquentCollection([$chosenMatchRes]));

        $service = new LiveLeaderboardService($repo);
        $payload = $service->getScopeStandings($tournament, ObsLeaderboardScope::Stage, 5, 99);

        $this->assertTrue($payload['has_match_kills']);
        $this->assertSame(18, $payload['standings'][0]['kills']);
        $this->assertSame(3, $payload['standings'][0]['match_kills']);
        $this->assertSame(34, $payload['standings'][0]['points']);
    }

    public function test_tie_breaker_prioritizes_placement_points_before_kill_points(): void
    {
        $repo    = Mockery::mock(LiveMatchScoreRepositoryInterface::class);
        $service = new LiveLeaderboardService($repo);

        $pointSystem = new PointSystem(['kill_point' => 1.0, 'status' => true]);
        $rule1 = new PointSystemRule(['placement' => 1, 'placement_points' => 10]);
        $rule4 = new PointSystemRule(['placement' => 4, 'placement_points' => 4]);
        $pointSystem->setRelation('rules', new EloquentCollection([$rule1, $rule4]));

        $group = new Group(['id' => 5, 'name' => 'Group A']);
        $group->setRelation('pointSystems', new EloquentCollection([$pointSystem]));

        $match = new GameMatch(['id' => 10, 'group_id' => 5, 'match_number' => 1, 'status' => MatchStatus::Live]);
        $match->setRelation('group', $group);

        $teamPlacementHeavy = new Team(['name' => 'Placement Kings', 'short_name' => 'PK']);
        $teamPlacementHeavy->id = 1;
        $teamKillHeavy = new Team(['name' => 'Kill Heavy', 'short_name' => 'KH']);
        $teamKillHeavy->id = 2;

        // Both teams finish with 12 total points: Team 1 = 10 place + 2 kill; Team 2 = 4 place + 8 kill
        $score1 = new LiveMatchScore([
            'team_id' => 1, 'kills' => 2, 'alive_players' => 0, 'is_eliminated' => true, 'eliminated_rank' => 1,
            'bonus_points' => 0, 'penalty_points' => 0,
        ]);
        $score1->setRelation('team', $teamPlacementHeavy);

        $score2 = new LiveMatchScore([
            'team_id' => 2, 'kills' => 8, 'alive_players' => 0, 'is_eliminated' => true, 'eliminated_rank' => 4,
            'bonus_points' => 0, 'penalty_points' => 0,
        ]);
        $score2->setRelation('team', $teamKillHeavy);

        $rows = $service->buildMatchLiveRows($match, collect([$score2, $score1]), 4);

        $this->assertSame(12, $rows[0]['points']);
        $this->assertSame(12, $rows[1]['points']);
        $this->assertSame(1, $rows[0]['team_id']);
        $this->assertSame(10, $rows[0]['placement_points']);
        $this->assertSame(2, $rows[1]['team_id']);
        $this->assertSame(4, $rows[1]['placement_points']);
    }
}
