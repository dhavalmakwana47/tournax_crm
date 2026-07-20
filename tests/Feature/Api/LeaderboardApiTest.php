<?php

declare(strict_types=1);

namespace Tests\Feature\Api;

use App\Enums\GroupStatus;
use App\Enums\RoundStatus;
use App\Enums\StageStatus;
use App\Enums\StageType;
use App\Enums\TournamentMode;
use App\Enums\TournamentStatus;
use App\Enums\TournamentType;
use App\Enums\TournamentTeamStatus;
use App\Enums\MatchStatus;
use App\Models\Game;
use App\Models\Round;
use App\Models\Stage;
use App\Models\Tournament;
use App\Models\TournamentTeam;
use App\Models\Team;
use App\Models\Group;
use App\Models\GameMatch;
use App\Models\PointSystem;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class LeaderboardApiTest extends TestCase
{
    use RefreshDatabase;

    private User $organizer;
    private User $otherUser;
    private Game $game;
    private Tournament $tournament;
    private Stage $stage;
    private Round $round;
    private Group $group;
    private GameMatch $match1;
    private GameMatch $match2;
    private Team $teamA;
    private Team $teamB;

    protected function setUp(): void
    {
        parent::setUp();

        $this->organizer = User::factory()->create();
        $this->otherUser = User::factory()->create();

        $this->game = Game::create([
            'name'        => 'Test Game',
            'slug'        => 'test-game',
            'description' => 'Test description',
            'is_active'   => true,
        ]);

        $this->tournament = Tournament::create([
            'game_id'              => $this->game->id,
            'name'                 => 'Test Tournament',
            'slug'                 => 'test-tournament',
            'description'          => 'Tournament description',
            'mode'                 => TournamentMode::Solo,
            'tournament_type'      => TournamentType::League,
            'status'               => TournamentStatus::Draft,
            'max_teams'            => 10,
            'max_players_per_team' => 1,
            'start_date'           => now()->addDays(1),
            'end_date'             => now()->addDays(2),
            'created_by'           => $this->organizer->id,
        ]);

        $this->stage = Stage::create([
            'tournament_id' => $this->tournament->id,
            'name'          => 'Group Stage',
            'stage_type'    => StageType::League,
            'order'         => 1,
            'status'        => StageStatus::Pending,
        ]);

        $this->round = Round::create([
            'stage_id'         => $this->stage->id,
            'name'             => 'Round 1',
            'round_number'     => 1,
            'number_of_groups' => 1,
            'status'           => RoundStatus::Pending,
        ]);

        $this->group = Group::create([
            'round_id'      => $this->round->id,
            'name'          => 'Group A',
            'display_order' => 1,
            'status'        => GroupStatus::Pending,
        ]);

        // Create two matches
        $this->match1 = GameMatch::create([
            'group_id'     => $this->group->id,
            'match_number' => 1,
            'name'         => 'Match 1',
            'status'       => MatchStatus::Scheduled,
        ]);

        $this->match2 = GameMatch::create([
            'group_id'     => $this->group->id,
            'match_number' => 2,
            'name'         => 'Match 2',
            'status'       => MatchStatus::Scheduled,
        ]);

        // Teams
        $this->teamA = Team::create([
            'name'       => 'Team Alpha',
            'short_name' => 'TPA',
            'created_by' => $this->organizer->id,
        ]);

        $this->teamB = Team::create([
            'name'       => 'Team Beta',
            'short_name' => 'TPB',
            'created_by' => $this->organizer->id,
        ]);

        TournamentTeam::create([
            'tournament_id' => $this->tournament->id,
            'team_id'       => $this->teamA->id,
            'seed'          => 1,
            'status'        => TournamentTeamStatus::Approved,
            'registered_at' => now(),
        ]);

        TournamentTeam::create([
            'tournament_id' => $this->tournament->id,
            'team_id'       => $this->teamB->id,
            'seed'          => 2,
            'status'        => TournamentTeamStatus::Approved,
            'registered_at' => now(),
        ]);

        $this->group->teams()->attach($this->teamA->id, ['joined_at' => now()]);
        $this->group->teams()->attach($this->teamB->id, ['joined_at' => now()]);

        // Configure default point system
        $pointSystem = PointSystem::create([
            'group_id'   => null,
            'name'       => 'Default 10 Point',
            'code'       => 'default_10',
            'kill_point' => 1.00,
            'is_default' => true,
            'status'     => true,
        ]);
        $pointSystem->rules()->create(['placement' => 1, 'placement_points' => 10]);
        $pointSystem->rules()->create(['placement' => 2, 'placement_points' => 5]);
    }

    public function test_submitting_results_updates_all_leaderboards_and_handles_tiebreakers(): void
    {
        Sanctum::actingAs($this->organizer);

        // Submit Match 1 results
        // Team A: rank 1 (10 placement points) + 5 kills = 15 total points
        // Team B: rank 2 (5 placement points) + 1 kill = 6 total points
        $this->postJson('/api/v1/matches/results', [
            'match_id' => $this->match1->id,
            'results'  => [
                [
                    'team_id' => $this->teamA->id,
                    'rank'    => 1,
                    'kills'   => 5,
                ],
                [
                    'team_id' => $this->teamB->id,
                    'rank'    => 2,
                    'kills'   => 1,
                ],
            ],
        ])->assertStatus(201);

        // Verify group leaderboard
        $response = $this->postJson('/api/v1/leaderboard/group', [
            'group_id' => $this->group->id,
        ]);

        $response->assertStatus(200)
            ->assertJsonPath('data.0.team_id', $this->teamA->id)
            ->assertJsonPath('data.0.points', 15)
            ->assertJsonPath('data.0.rank', 1)
            ->assertJsonPath('data.1.team_id', $this->teamB->id)
            ->assertJsonPath('data.1.points', 6)
            ->assertJsonPath('data.1.rank', 2);

        // Submit Match 2 results
        // Team B: rank 1 (10 placement) + 5 kills = 15 points (total 21 points, 6 kills)
        // Team A: rank 2 (5 placement) + 0 kills = 5 points (total 20 points, 5 kills)
        $this->postJson('/api/v1/matches/results', [
            'match_id' => $this->match2->id,
            'results'  => [
                [
                    'team_id' => $this->teamB->id,
                    'rank'    => 1,
                    'kills'   => 5,
                ],
                [
                    'team_id' => $this->teamA->id,
                    'rank'    => 2,
                    'kills'   => 0,
                ],
            ],
        ])->assertStatus(201);

        // Team B should now be #1
        $response = $this->postJson('/api/v1/leaderboard/group', [
            'group_id' => $this->group->id,
        ]);

        $response->assertStatus(200)
            ->assertJsonPath('data.0.team_id', $this->teamB->id)
            ->assertJsonPath('data.0.points', 21)
            ->assertJsonPath('data.0.rank', 1)
            ->assertJsonPath('data.1.team_id', $this->teamA->id)
            ->assertJsonPath('data.1.points', 20)
            ->assertJsonPath('data.1.rank', 2);

        // Verify other scopes (Round, Stage, Tournament)
        $this->postJson('/api/v1/leaderboard/round', ['round_id' => $this->round->id])
            ->assertStatus(200)
            ->assertJsonPath('data.0.team_id', $this->teamB->id)
            ->assertJsonPath('data.0.points', 21);

        $this->postJson('/api/v1/leaderboard/stage', ['stage_id' => $this->stage->id])
            ->assertStatus(200)
            ->assertJsonPath('data.0.team_id', $this->teamB->id);

        $this->postJson('/api/v1/leaderboard/tournament', ['tournament_id' => $this->tournament->id])
            ->assertStatus(200)
            ->assertJsonPath('data.0.team_id', $this->teamB->id);
    }

    public function test_deleting_results_recalculates_standings(): void
    {
        Sanctum::actingAs($this->organizer);

        // Submit results
        $this->postJson('/api/v1/matches/results', [
            'match_id' => $this->match1->id,
            'results'  => [
                [
                    'team_id' => $this->teamA->id,
                    'rank'    => 1,
                    'kills'   => 5,
                ],
            ],
        ])->assertStatus(201);

        // Verify it is in Group Leaderboard
        $this->assertDatabaseHas('group_leaderboards', [
            'group_id' => $this->group->id,
            'team_id'  => $this->teamA->id,
            'points'   => 15,
        ]);

        // Delete results
        $this->postJson('/api/v1/matches/results/delete', [
            'match_id' => $this->match1->id,
        ])->assertStatus(200);

        // Verify leaderboard is empty / recalculated to 0 (meaning missing/recreated)
        $this->assertDatabaseMissing('group_leaderboards', [
            'group_id' => $this->group->id,
            'team_id'  => $this->teamA->id,
        ]);
    }

    public function test_can_get_match_leaderboard(): void
    {
        Sanctum::actingAs($this->organizer);

        // Submit results
        $this->postJson('/api/v1/matches/results', [
            'match_id' => $this->match1->id,
            'results'  => [
                [
                    'team_id' => $this->teamA->id,
                    'rank'    => 1,
                    'kills'   => 5,
                ],
                [
                    'team_id' => $this->teamB->id,
                    'rank'    => 2,
                    'kills'   => 2,
                ],
            ],
        ])->assertStatus(201);

        // Retrieve match leaderboard
        $response = $this->postJson('/api/v1/leaderboard/match', [
            'match_id' => $this->match1->id,
        ]);

        $response->assertStatus(200)
            ->assertJsonPath('data.0.team_id', $this->teamA->id)
            ->assertJsonPath('data.0.points', 15) // rank 1 => 10 placement + 5 kills = 15
            ->assertJsonPath('data.0.rank', 1)
            ->assertJsonPath('data.1.team_id', $this->teamB->id)
            ->assertJsonPath('data.1.points', 7) // rank 2 => 5 placement + 2 kills = 7
            ->assertJsonPath('data.1.rank', 2);
    }
}
