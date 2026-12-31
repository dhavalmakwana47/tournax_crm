<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\DTOs\LiveMatch\LiveScoreActionDTO;
use App\Http\Resources\Tournament\MatchResource;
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
            ['side', 'side_pro', 'side_winter', 'table', 'table_pro', 'table_winter'],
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

    public function test_live_scorer_panel_only_includes_teams_with_assigned_slots_and_prunes_unslotted_teams(): void
    {
        $tournament = new Tournament(['name' => 'Pro Series', 'max_players_per_team' => 4, 'obs_token' => 'tok']);
        $tournament->id = 1;
        $stage = new Stage(['tournament_id' => 1]);
        $stage->setRelation('tournament', $tournament);
        $round = new Round(['stage_id' => 1]);
        $round->setRelation('stage', $stage);

        $slottedTeam = new Team(['name' => 'Slotted Squad', 'short_name' => 'SLOT']);
        $slottedTeam->id = 11;
        $slottedTeam->setRelation('pivot', new class {
            public int $slot = 2;
        });

        $unslottedMatchTeam = new Team(['name' => 'No Slot Yet', 'short_name' => 'NSLT']);
        $unslottedMatchTeam->id = 12;
        $unslottedMatchTeam->setRelation('pivot', new class {
            public ?int $slot = null;
        });

        $otherGroupTeam = new Team(['name' => 'Other Group Squad', 'short_name' => 'OTHR']);
        $otherGroupTeam->id = 13;

        $group = new Group(['id' => 5, 'round_id' => 1, 'name' => 'Group A']);
        $group->setRelation('round', $round);
        $group->setRelation('teams', new EloquentCollection([$slottedTeam, $unslottedMatchTeam, $otherGroupTeam]));
        $group->setRelation('pointSystems', new EloquentCollection());

        $match = new GameMatch(['id' => 32, 'group_id' => 5, 'match_number' => 1, 'status' => MatchStatus::Live]);
        $match->id = 32;
        $match->setRelation('group', $group);
        $match->setRelation('teams', new EloquentCollection([$slottedTeam, $unslottedMatchTeam]));
        $match->setRelation('results', new EloquentCollection());

        $staleScore1 = new LiveMatchScore(['team_id' => 11, 'kills' => 2, 'alive_players' => 4, 'is_eliminated' => false, 'bonus_points' => 0, 'penalty_points' => 0]);
        $staleScore1->setRelation('team', $slottedTeam);
        $staleScore2 = new LiveMatchScore(['team_id' => 12, 'kills' => 0, 'alive_players' => 4, 'is_eliminated' => false, 'bonus_points' => 0, 'penalty_points' => 0]);
        $staleScore2->setRelation('team', $unslottedMatchTeam);
        $staleScore3 = new LiveMatchScore(['team_id' => 13, 'kills' => 0, 'alive_players' => 4, 'is_eliminated' => false, 'bonus_points' => 0, 'penalty_points' => 0]);
        $staleScore3->setRelation('team', $otherGroupTeam);

        $repo = Mockery::mock(LiveMatchScoreRepositoryInterface::class);
        $repo->shouldReceive('findMatchWithContext')->once()->with(32)->andReturn($match);
        $repo->shouldReceive('ensureTournamentObsToken')->once()->with($tournament)->andReturn('tok');
        $repo->shouldReceive('getByMatch')->once()->with(32)->andReturn(new EloquentCollection([$staleScore1, $staleScore2, $staleScore3]));
        $repo->shouldReceive('pruneUnassignedTeams')->once()->with(32, [11]);

        $lbService = Mockery::mock(LiveLeaderboardService::class);
        $lbService->shouldReceive('resolveScoringRules')->once()->with($match)->andReturn([1.0, []]);
        $lbService->shouldReceive('getScopeStandings')
            ->once()
            ->with($tournament, ObsLeaderboardScope::Match, 32)
            ->andReturn(['standings' => [['team_id' => 11, 'slot' => 2]]]);

        $mrService = Mockery::mock(MatchResultService::class);

        $service = new LiveMatchScoreService($repo, $lbService, $mrService);
        $panel = $service->getPanelState(32, 99);

        $this->assertCount(1, $panel['live_scores']);
        $this->assertSame(11, $panel['live_scores'][0]->team_id);
    }

    public function test_live_scorer_throws_when_no_teams_have_slots_assigned_even_if_group_has_teams(): void
    {
        $tournament = new Tournament(['name' => 'Pro Series', 'max_players_per_team' => 4, 'obs_token' => 'tok']);
        $tournament->id = 1;
        $stage = new Stage(['tournament_id' => 1]);
        $stage->setRelation('tournament', $tournament);
        $round = new Round(['stage_id' => 1]);
        $round->setRelation('stage', $stage);

        $groupOnlyTeam = new Team(['name' => 'Group Only Squad', 'short_name' => 'GRP']);
        $groupOnlyTeam->id = 20;

        $group = new Group(['id' => 5, 'round_id' => 1, 'name' => 'Group A']);
        $group->setRelation('round', $round);
        $group->setRelation('teams', new EloquentCollection([$groupOnlyTeam]));

        $match = new GameMatch(['id' => 32, 'group_id' => 5, 'status' => MatchStatus::Scheduled]);
        $match->id = 32;
        $match->setRelation('group', $group);
        $match->setRelation('teams', new EloquentCollection());

        $repo = Mockery::mock(LiveMatchScoreRepositoryInterface::class);
        $repo->shouldReceive('findMatchWithContext')->once()->with(32)->andReturn($match);
        $repo->shouldReceive('ensureTournamentObsToken')->once()->with($tournament)->andReturn('tok');
        $repo->shouldReceive('getByMatch')->once()->with(32)->andReturn(new EloquentCollection());

        $service = new LiveMatchScoreService(
            $repo,
            Mockery::mock(LiveLeaderboardService::class),
            Mockery::mock(MatchResultService::class)
        );

        $this->expectException(LiveScoreException::class);
        $service->getPanelState(32, 99);
    }

    public function test_apply_action_marks_completed_match_live_so_aggregate_obs_scopes_receive_live_updates(): void
    {
        $tournament = new Tournament(['name' => 'Pro Series', 'max_players_per_team' => 4]);
        $tournament->id = 1;
        $stage = new Stage(['id' => 10, 'tournament_id' => 1]);
        $stage->setRelation('tournament', $tournament);
        $round = new Round(['id' => 20, 'stage_id' => 10]);
        $round->setRelation('stage', $stage);
        $group = new Group(['id' => 30, 'round_id' => 20]);
        $group->setRelation('round', $round);

        $match = new GameMatch(['id' => 32, 'group_id' => 30, 'status' => MatchStatus::Completed]);
        $match->id = 32;
        $match->setRelation('group', $group);

        $team = new Team(['name' => 'GodLike', 'short_name' => 'GODL']);
        $team->id = 11;
        $score = new LiveMatchScore([
            'id' => 50,
            'match_id' => 32,
            'team_id' => 11,
            'kills' => 3,
            'alive_players' => 4,
            'is_eliminated' => false,
            'bonus_points' => 0,
            'penalty_points' => 0,
        ]);
        $score->setRelation('team', $team);

        $repo = Mockery::mock(LiveMatchScoreRepositoryInterface::class);
        $repo->shouldReceive('findMatchWithContext')->once()->with(32)->andReturn($match);
        $repo->shouldReceive('getByMatch')->twice()->with(32)->andReturn(new EloquentCollection([$score]));
        $repo->shouldReceive('markMatchLive')->once()->with($match);
        $repo->shouldReceive('saveTeamScore')->once()->with($score, Mockery::on(fn (array $attrs): bool => $attrs['kills'] === 4))->andReturn($score);

        $lbService = Mockery::mock(LiveLeaderboardService::class);
        $lbService->shouldReceive('getScopeStandings')->once()->with($tournament, ObsLeaderboardScope::Match, 32)->andReturn(['standings' => []]);

        $service = new LiveMatchScoreService($repo, $lbService, Mockery::mock(MatchResultService::class));
        $service->applyAction(LiveScoreActionDTO::fromArray(['team_id' => 11, 'action' => 'kill_plus'], 32, 1));

        $this->assertSame(MatchStatus::Live, $match->status);
    }

    public function test_aggregate_scopes_merge_completed_matches_and_live_match_scores(): void
    {
        $tournament = new Tournament(['name' => 'Pro Series', 'max_players_per_team' => 4]);
        $tournament->id = 1;

        $team = new Team(['name' => 'GodLike Esports', 'short_name' => 'GODL']);
        $team->id = 11;
        $team->setRelation('pivot', new class {
            public int $slot = 1;
        });

        $pointSystem = new PointSystem(['kill_point' => 1.0, 'status' => true]);
        $pointSystem->setRelation('rules', new EloquentCollection([
            new PointSystemRule(['placement' => 1, 'placement_points' => 10]),
        ]));
        $group = new Group(['id' => 14, 'name' => 'Group A']);
        $group->setRelation('pointSystems', new EloquentCollection([$pointSystem]));

        $liveScore = new LiveMatchScore([
            'match_id' => 32,
            'team_id' => 11,
            'kills' => 5,
            'alive_players' => 3,
            'is_eliminated' => false,
            'bonus_points' => 0,
            'penalty_points' => 0,
        ]);
        $liveScore->setRelation('team', $team);

        $liveMatch = new GameMatch(['id' => 32, 'group_id' => 14, 'status' => MatchStatus::Live]);
        $liveMatch->id = 32;
        $liveMatch->setRelation('group', $group);
        $liveMatch->setRelation('teams', new EloquentCollection([$team]));
        $liveMatch->setRelation('liveScores', new EloquentCollection([$liveScore]));

        $priorCompleted = (object) [
            'team_id' => 11,
            'team_name' => 'GodLike Esports',
            'team_short_name' => 'GODL',
            'team_logo' => null,
            'matches' => 1,
            'wins' => 1,
            'kills' => 7,
            'kill_points' => 7,
            'placement_points' => 10,
            'points' => 17,
        ];

        $repo = Mockery::mock(LiveMatchScoreRepositoryInterface::class);
        $service = new LiveLeaderboardService($repo);

        foreach ([ObsLeaderboardScope::Group, ObsLeaderboardScope::Round, ObsLeaderboardScope::Stage, ObsLeaderboardScope::Tournament] as $scope) {
            if ($scope === ObsLeaderboardScope::Group) {
                $repo->shouldReceive('findGroupInTournament')->once()->andReturn($group);
            } elseif ($scope === ObsLeaderboardScope::Round) {
                $repo->shouldReceive('findRoundInTournament')->once()->andReturn(new Round(['id' => 3, 'name' => 'Round 1']));
            } elseif ($scope === ObsLeaderboardScope::Stage) {
                $repo->shouldReceive('findStageInTournament')->once()->andReturn(new Stage(['id' => 1, 'name' => 'Qualifiers']));
            }

            $repo->shouldReceive('getTeamsInScope')->once()->andReturn(new EloquentCollection([$team]));
            $repo->shouldReceive('getCompletedResultsForScope')->once()->andReturn(collect([$priorCompleted]));
            $repo->shouldReceive('getLiveMatchesForScope')->once()->andReturn(new EloquentCollection([$liveMatch]));

            $payload = $service->getScopeStandings($tournament, $scope, 14, 32);

            $this->assertTrue($payload['is_live'], "Expected {$scope->value} overlay to show live.");
            $this->assertTrue($payload['has_match_kills']);
            $this->assertSame(12, $payload['standings'][0]['kills']); // 7 prior + 5 live
            $this->assertSame(5, $payload['standings'][0]['match_kills']);
            $this->assertSame(32, $payload['standings'][0]['points']); // 17 prior + 10 WWCD + 5 live kills
        }
    }

    public function test_match_resource_exposes_slot_numbers_sorted_for_match_results_drawer(): void
    {
        $teamSlotTwo = new Team(['name' => 'Second Slot', 'short_name' => 'SEC']);
        $teamSlotTwo->id = 2;
        $teamSlotTwo->setRelation('pivot', new class {
            public ?int $slot = 2;
            public ?string $lane = null;
            public string $status = 'confirmed';
        });

        $teamNoSlot = new Team(['name' => 'No Slot', 'short_name' => 'NONE']);
        $teamNoSlot->id = 3;
        $teamNoSlot->setRelation('pivot', new class {
            public ?int $slot = null;
            public ?string $lane = null;
            public string $status = 'confirmed';
        });

        $match = new GameMatch(['match_number' => 1, 'status' => MatchStatus::Scheduled]);
        $match->id = 32;
        $match->setRelation('teams', new EloquentCollection([$teamSlotTwo, $teamNoSlot]));

        $resolved = (new MatchResource($match))->resolve();

        $this->assertCount(2, $resolved['teams']);
        $this->assertSame(null, $resolved['teams'][0]['slot']);
        $this->assertSame(2, $resolved['teams'][1]['slot']);
    }

    public function test_knock_plus_and_knock_minus_update_and_clamp_knocked_players(): void
    {
        $tournament = new Tournament(['name' => 'Pro Series', 'max_players_per_team' => 4]);
        $tournament->id = 1;
        $stage = new Stage(['id' => 10, 'tournament_id' => 1]);
        $stage->setRelation('tournament', $tournament);
        $round = new Round(['id' => 20, 'stage_id' => 10]);
        $round->setRelation('stage', $stage);
        $group = new Group(['id' => 30, 'round_id' => 20]);
        $group->setRelation('round', $round);

        $match = new GameMatch(['id' => 32, 'group_id' => 30, 'status' => MatchStatus::Live]);
        $match->id = 32;
        $match->setRelation('group', $group);

        $team = new Team(['name' => 'GodLike', 'short_name' => 'GODL']);
        $team->id = 11;
        $score = new LiveMatchScore([
            'id'              => 50,
            'match_id'        => 32,
            'team_id'         => 11,
            'kills'           => 2,
            'alive_players'   => 3,
            'knocked_players' => 0,
            'is_eliminated'   => false,
            'bonus_points'    => 0,
            'penalty_points'  => 0,
        ]);
        $score->setRelation('team', $team);

        $repo = Mockery::mock(LiveMatchScoreRepositoryInterface::class);
        $repo->shouldReceive('findMatchWithContext')->twice()->with(32)->andReturn($match);
        $repo->shouldReceive('getByMatch')->times(4)->with(32)->andReturn(new EloquentCollection([$score]));
        $repo->shouldReceive('saveTeamScore')
            ->once()
            ->with($score, Mockery::on(fn (array $attrs): bool => $attrs['knocked_players'] === 1))
            ->andReturnUsing(function (LiveMatchScore $s, array $attrs): LiveMatchScore {
                $s->knocked_players = $attrs['knocked_players'];

                return $s;
            });
        $repo->shouldReceive('saveTeamScore')
            ->once()
            ->with($score, Mockery::on(fn (array $attrs): bool => $attrs['knocked_players'] === 0))
            ->andReturnUsing(function (LiveMatchScore $s, array $attrs): LiveMatchScore {
                $s->knocked_players = $attrs['knocked_players'];

                return $s;
            });

        $lbService = Mockery::mock(LiveLeaderboardService::class);
        $lbService->shouldReceive('getScopeStandings')->twice()->with($tournament, ObsLeaderboardScope::Match, 32)->andReturn(['standings' => []]);

        $service = new LiveMatchScoreService($repo, $lbService, Mockery::mock(MatchResultService::class));

        $service->applyAction(LiveScoreActionDTO::fromArray(['team_id' => 11, 'action' => 'knock_plus'], 32, 1));
        $this->assertSame(1, $score->knocked_players);

        $service->applyAction(LiveScoreActionDTO::fromArray(['team_id' => 11, 'action' => 'knock_minus'], 32, 1));
        $this->assertSame(0, $score->knocked_players);
    }

    public function test_knock_plus_cannot_reach_or_exceed_alive_players_count(): void
    {
        $tournament = new Tournament(['name' => 'Pro Series', 'max_players_per_team' => 4]);
        $tournament->id = 1;
        $stage = new Stage(['id' => 10, 'tournament_id' => 1]);
        $stage->setRelation('tournament', $tournament);
        $round = new Round(['id' => 20, 'stage_id' => 10]);
        $round->setRelation('stage', $stage);
        $group = new Group(['id' => 30, 'round_id' => 20]);
        $group->setRelation('round', $round);

        $match = new GameMatch(['id' => 32, 'group_id' => 30, 'status' => MatchStatus::Live]);
        $match->id = 32;
        $match->setRelation('group', $group);

        $team = new Team(['name' => 'GodLike', 'short_name' => 'GODL']);
        $team->id = 11;
        // 3 alive players => maximum knocked allowed is 2 (strictly less than 3)
        $score = new LiveMatchScore([
            'id'              => 50,
            'match_id'        => 32,
            'team_id'         => 11,
            'kills'           => 2,
            'alive_players'   => 3,
            'knocked_players' => 2,
            'is_eliminated'   => false,
            'bonus_points'    => 0,
            'penalty_points'  => 0,
        ]);
        $score->setRelation('team', $team);

        $repo = Mockery::mock(LiveMatchScoreRepositoryInterface::class);
        $repo->shouldReceive('findMatchWithContext')->once()->with(32)->andReturn($match);
        $repo->shouldReceive('getByMatch')->twice()->with(32)->andReturn(new EloquentCollection([$score]));
        $repo->shouldReceive('saveTeamScore')
            ->once()
            ->with($score, Mockery::on(fn (array $attrs): bool => $attrs['knocked_players'] === 2))
            ->andReturn($score);

        $lbService = Mockery::mock(LiveLeaderboardService::class);
        $lbService->shouldReceive('getScopeStandings')->once()->with($tournament, ObsLeaderboardScope::Match, 32)->andReturn(['standings' => []]);

        $service = new LiveMatchScoreService($repo, $lbService, Mockery::mock(MatchResultService::class));
        $service->applyAction(LiveScoreActionDTO::fromArray(['team_id' => 11, 'action' => 'knock_plus'], 32, 1));

        $this->assertSame(2, $score->knocked_players);
    }

    public function test_aggregate_scopes_filter_standings_to_selected_match_teams_when_match_id_provided(): void
    {
        $tournament = new Tournament(['name' => 'Pro Series', 'max_players_per_team' => 4]);
        $tournament->id = 1;

        $stage = new Stage(['id' => 5, 'tournament_id' => 1, 'name' => 'Knockouts']);
        $round = new Round(['id' => 6, 'stage_id' => 5, 'name' => 'Round 1']);
        $round->setRelation('stage', $stage);
        $groupB = new Group(['id' => 14, 'round_id' => 6, 'name' => 'Group B']);
        $groupB->setRelation('round', $round);
        $groupB->setRelation('pointSystems', new EloquentCollection());

        $teamA1 = new Team(['name' => 'Alpha Group A', 'short_name' => 'ALPA']);
        $teamA1->id = 101;
        $teamA2 = new Team(['name' => 'Bravo Group A', 'short_name' => 'BRVA']);
        $teamA2->id = 102;

        $teamB1 = new Team(['name' => 'GodLike Group B', 'short_name' => 'GODL']);
        $teamB1->id = 201;
        $teamB1->setRelation('pivot', (object) ['slot' => 1]);
        $teamB2 = new Team(['name' => 'Soul Group B', 'short_name' => 'SOUL']);
        $teamB2->id = 202;
        $teamB2->setRelation('pivot', (object) ['slot' => 2]);

        $completedAgg = collect([
            (object) [
                'team_id' => 101, 'team_name' => 'Alpha Group A', 'team_short_name' => 'ALPA', 'team_logo' => null,
                'matches' => 2, 'wins' => 1, 'kills' => 20, 'kill_points' => 20, 'placement_points' => 30, 'points' => 50,
            ],
            (object) [
                'team_id' => 201, 'team_name' => 'GodLike Group B', 'team_short_name' => 'GODL', 'team_logo' => null,
                'matches' => 1, 'wins' => 1, 'kills' => 12, 'kill_points' => 12, 'placement_points' => 28, 'points' => 40,
            ],
            (object) [
                'team_id' => 102, 'team_name' => 'Bravo Group A', 'team_short_name' => 'BRVA', 'team_logo' => null,
                'matches' => 2, 'wins' => 0, 'kills' => 15, 'kill_points' => 15, 'placement_points' => 20, 'points' => 35,
            ],
            (object) [
                'team_id' => 202, 'team_name' => 'Soul Group B', 'team_short_name' => 'SOUL', 'team_logo' => null,
                'matches' => 1, 'wins' => 0, 'kills' => 5, 'kill_points' => 5, 'placement_points' => 10, 'points' => 15,
            ],
        ]);

        $liveScoreB1 = new LiveMatchScore([
            'match_id' => 48, 'team_id' => 201, 'kills' => 3, 'alive_players' => 4,
            'is_eliminated' => false, 'bonus_points' => 0, 'penalty_points' => 0,
        ]);
        $liveScoreB1->setRelation('team', $teamB1);

        $liveScoreB2 = new LiveMatchScore([
            'match_id' => 48, 'team_id' => 202, 'kills' => 1, 'alive_players' => 0,
            'is_eliminated' => true, 'eliminated_rank' => 2, 'bonus_points' => 0, 'penalty_points' => 0,
        ]);
        $liveScoreB2->setRelation('team', $teamB2);

        $match48 = new GameMatch(['id' => 48, 'group_id' => 14, 'status' => MatchStatus::Live]);
        $match48->id = 48;
        $match48->setRelation('group', $groupB);
        $match48->setRelation('teams', new EloquentCollection([$teamB1, $teamB2]));
        $match48->setRelation('liveScores', new EloquentCollection([$liveScoreB1, $liveScoreB2]));

        $allTeams = new EloquentCollection([$teamA1, $teamA2, $teamB1, $teamB2]);

        $repo = Mockery::mock(LiveMatchScoreRepositoryInterface::class);
        $repo->shouldReceive('getDefaultPointSystem')->andReturnNull();
        $service = new LiveLeaderboardService($repo);

        // With match_id=48, Stage/Round/Tournament scopes only show Match 48's teams [201, 202]
        foreach ([ObsLeaderboardScope::Group, ObsLeaderboardScope::Round, ObsLeaderboardScope::Stage, ObsLeaderboardScope::Tournament] as $scope) {
            if ($scope === ObsLeaderboardScope::Group) {
                $repo->shouldReceive('findGroupInTournament')->once()->andReturn($groupB);
            } elseif ($scope === ObsLeaderboardScope::Round) {
                $repo->shouldReceive('findRoundInTournament')->once()->andReturn($round);
            } elseif ($scope === ObsLeaderboardScope::Stage) {
                $repo->shouldReceive('findStageInTournament')->once()->andReturn($stage);
            }

            $repo->shouldReceive('getTeamsInScope')->once()->andReturn($allTeams);
            $repo->shouldReceive('getCompletedResultsForScope')->once()->andReturn($completedAgg);
            $repo->shouldReceive('getLiveMatchesForScope')->once()->andReturn(new EloquentCollection([$match48]));

            $payload = $service->getScopeStandings($tournament, $scope, 5, 48);

            $this->assertSame(2, $payload['total_squads'], "Expected {$scope->value} overlay with match_id=48 to contain only the 2 match teams.");
            $this->assertSame(1, $payload['alive_squads']);
            $this->assertSame([201, 202], array_column($payload['standings'], 'team_id'));
            // Team 201 cumulative: 40 prior + 3 live kills = 43 (behind Team 101's 50, ahead of Team 102's 35 => Rank #2)
            $this->assertSame(43, $payload['standings'][0]['points']);
            $this->assertSame(2, $payload['standings'][0]['rank']);
            // Team 202 cumulative: 15 prior + 1 live kill = 16 (Rank #4)
            $this->assertSame(16, $payload['standings'][1]['points']);
            $this->assertSame(4, $payload['standings'][1]['rank']);
        }

        // Without match_id (null), full Tournament scope still returns all 4 teams across groups
        $repo->shouldReceive('getTeamsInScope')->once()->andReturn($allTeams);
        $repo->shouldReceive('getCompletedResultsForScope')->once()->andReturn($completedAgg);
        $repo->shouldReceive('getLiveMatchesForScope')->once()->andReturn(new EloquentCollection([$match48]));

        $unfiltered = $service->getScopeStandings($tournament, ObsLeaderboardScope::Tournament, 1, null);
        $this->assertSame(4, $unfiltered['total_squads']);
        $this->assertSame([101, 201, 102, 202], array_column($unfiltered['standings'], 'team_id'));
    }

    public function test_scheduled_match_id_uses_slotted_match_teams_to_filter_stage_standings(): void
    {
        $tournament = new Tournament(['name' => 'Pro Series', 'max_players_per_team' => 4]);
        $tournament->id = 1;
        $stage = new Stage(['id' => 5, 'tournament_id' => 1, 'name' => 'Knockouts']);

        $team1 = new Team(['name' => 'Group A Top', 'short_name' => 'GRPA']);
        $team1->id = 101;
        $team2 = new Team(['name' => 'Match 49 Squad', 'short_name' => 'M49A']);
        $team2->id = 201;
        $team2->setRelation('pivot', (object) ['slot' => 1]);

        $scheduledMatch49 = new GameMatch(['id' => 49, 'group_id' => 14, 'status' => MatchStatus::Scheduled]);
        $scheduledMatch49->id = 49;
        $scheduledMatch49->setRelation('teams', new EloquentCollection([$team2]));

        $repo = Mockery::mock(LiveMatchScoreRepositoryInterface::class);
        $repo->shouldReceive('findStageInTournament')->once()->with(1, 5)->andReturn($stage);
        $repo->shouldReceive('getTeamsInScope')->once()->andReturn(new EloquentCollection([$team1, $team2]));
        $repo->shouldReceive('getCompletedResultsForScope')->once()->andReturn(collect([
            (object) [
                'team_id' => 101, 'team_name' => 'Group A Top', 'team_short_name' => 'GRPA', 'team_logo' => null,
                'matches' => 2, 'wins' => 1, 'kills' => 10, 'kill_points' => 10, 'placement_points' => 20, 'points' => 30,
            ],
            (object) [
                'team_id' => 201, 'team_name' => 'Match 49 Squad', 'team_short_name' => 'M49A', 'team_logo' => null,
                'matches' => 1, 'wins' => 0, 'kills' => 4, 'kill_points' => 4, 'placement_points' => 6, 'points' => 10,
            ],
        ]));
        $repo->shouldReceive('getLiveMatchesForScope')->once()->andReturn(new EloquentCollection());
        $repo->shouldReceive('getCompletedMatchResults')->once()->with(49)->andReturn(new EloquentCollection());
        $repo->shouldReceive('findMatchInTournament')->once()->with(1, 49)->andReturn($scheduledMatch49);

        $service = new LiveLeaderboardService($repo);
        $payload = $service->getScopeStandings($tournament, ObsLeaderboardScope::Stage, 5, 49);

        $this->assertSame(1, $payload['total_squads']);
        $this->assertSame([201], array_column($payload['standings'], 'team_id'));
        $this->assertSame(10, $payload['standings'][0]['points']);
        $this->assertSame(2, $payload['standings'][0]['rank']);
    }

    public function test_selected_match_aggregate_standings_ignore_unfinalized_live_scores_from_other_matches(): void
    {
        $tournament = new Tournament(['name' => 'Pro Series', 'max_players_per_team' => 4]);
        $tournament->id = 1;

        $stage = new Stage(['id' => 5, 'tournament_id' => 1, 'name' => 'Knockouts']);
        $round = new Round(['id' => 6, 'stage_id' => 5, 'name' => 'Round 1']);
        $round->setRelation('stage', $stage);

        $group = new Group(['id' => 14, 'round_id' => 6, 'name' => 'Group A']);
        $group->setRelation('round', $round);
        $group->setRelation('pointSystems', new EloquentCollection());

        $team = new Team(['name' => 'GodLike Esports', 'short_name' => 'GODL']);
        $team->id = 201;
        $team->setRelation('pivot', (object) ['slot' => 1]);

        $completedAgg = collect([
            (object) [
                'team_id'          => 201,
                'team_name'        => 'GodLike Esports',
                'team_short_name'  => 'GODL',
                'team_logo'        => null,
                'matches'          => 1,
                'wins'             => 1,
                'kills'            => 10,
                'kill_points'      => 10,
                'placement_points' => 30,
                'points'           => 40,
            ],
        ]);

        // Another concurrent match (Match 47) is STILL LIVE in the same group with 15 unfinalized live kills.
        $otherLiveScore = new LiveMatchScore([
            'match_id'       => 47,
            'team_id'        => 201,
            'kills'          => 15,
            'alive_players'  => 4,
            'is_eliminated'  => false,
            'bonus_points'   => 0,
            'penalty_points' => 0,
        ]);
        $otherLiveScore->setRelation('team', $team);

        $otherLiveMatch47 = new GameMatch(['id' => 47, 'group_id' => 14, 'status' => MatchStatus::Live]);
        $otherLiveMatch47->id = 47;
        $otherLiveMatch47->setRelation('group', $group);
        $otherLiveMatch47->setRelation('teams', new EloquentCollection([$team]));
        $otherLiveMatch47->setRelation('liveScores', new EloquentCollection([$otherLiveScore]));

        // Selected match (Match 48) is live with 3 kills.
        $selectedLiveScore = new LiveMatchScore([
            'match_id'       => 48,
            'team_id'        => 201,
            'kills'          => 3,
            'alive_players'  => 4,
            'is_eliminated'  => false,
            'bonus_points'   => 0,
            'penalty_points' => 0,
        ]);
        $selectedLiveScore->setRelation('team', $team);

        $selectedLiveMatch48 = new GameMatch(['id' => 48, 'group_id' => 14, 'status' => MatchStatus::Live]);
        $selectedLiveMatch48->id = 48;
        $selectedLiveMatch48->setRelation('group', $group);
        $selectedLiveMatch48->setRelation('teams', new EloquentCollection([$team]));
        $selectedLiveMatch48->setRelation('liveScores', new EloquentCollection([$selectedLiveScore]));

        $repo = Mockery::mock(LiveMatchScoreRepositoryInterface::class);
        $repo->shouldReceive('getDefaultPointSystem')->andReturnNull();
        $repo->shouldReceive('findGroupInTournament')->once()->with(1, 14)->andReturn($group);
        $repo->shouldReceive('getTeamsInScope')->once()->andReturn(new EloquentCollection([$team]));
        $repo->shouldReceive('getCompletedResultsForScope')->once()->with(1, ObsLeaderboardScope::Group, 14, 48)->andReturn($completedAgg);
        $repo->shouldReceive('getLiveMatchesForScope')->once()->andReturn(new EloquentCollection([$otherLiveMatch47, $selectedLiveMatch48]));

        $service = new LiveLeaderboardService($repo);
        $payload = $service->getScopeStandings($tournament, ObsLeaderboardScope::Group, 14, 48);

        // Must only include submitted official results (40 pts / 10 kills) + Match 48's 3 kills = 43 pts / 13 kills (NOT Match 47's +15 kills)
        $this->assertTrue($payload['is_live']);
        $this->assertSame(2, $payload['standings'][0]['matches']);
        $this->assertSame(13, $payload['standings'][0]['kills']);
        $this->assertSame(3, $payload['standings'][0]['match_kills']);
        $this->assertSame(43, $payload['standings'][0]['points']);
    }
}
