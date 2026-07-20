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
use App\Models\Player;
use App\Models\Group;
use App\Models\GameMatch;
use App\Models\PointSystem;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class MatchResultApiTest extends TestCase
{
    use RefreshDatabase;

    private User $organizer;
    private User $otherUser;
    private Game $game;
    private Tournament $tournament;
    private Stage $stage;
    private Round $round;
    private Group $group;
    private GameMatch $match;
    private Team $team1;
    private Team $team2;
    private Player $player1;
    private Player $player2;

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
            'max_players_per_team' => 2,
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

        $this->match = GameMatch::create([
            'group_id'     => $this->group->id,
            'match_number' => 1,
            'name'         => 'Match 1',
            'status'       => MatchStatus::Scheduled,
        ]);

        // Teams setup
        $this->team1 = Team::create([
            'name'       => 'Alpha Esports',
            'short_name' => 'AES',
            'country'    => 'US',
            'created_by' => $this->organizer->id,
        ]);

        $this->team2 = Team::create([
            'name'       => 'Beta Esports',
            'short_name' => 'BES',
            'country'    => 'US',
            'created_by' => $this->organizer->id,
        ]);

        TournamentTeam::create([
            'tournament_id' => $this->tournament->id,
            'team_id'       => $this->team1->id,
            'seed'          => 1,
            'status'        => TournamentTeamStatus::Approved,
            'registered_at' => now(),
        ]);

        TournamentTeam::create([
            'tournament_id' => $this->tournament->id,
            'team_id'       => $this->team2->id,
            'seed'          => 2,
            'status'        => TournamentTeamStatus::Approved,
            'registered_at' => now(),
        ]);

        // Assign to group
        $this->group->teams()->attach($this->team1->id, ['joined_at' => now()]);
        $this->group->teams()->attach($this->team2->id, ['joined_at' => now()]);

        // Players setup
        $this->player1 = Player::create([
            'team_id' => $this->team1->id,
            'name'    => 'Alpha Player 1',
            'status'  => 'active',
        ]);

        $this->player2 = Player::create([
            'team_id' => $this->team2->id,
            'name'    => 'Beta Player 1',
            'status'  => 'active',
        ]);
    }

    public function test_organizer_can_submit_results_with_group_point_system(): void
    {
        // Custom group point system
        $pointSystem = PointSystem::create([
            'group_id'   => $this->group->id,
            'name'       => 'Custom 15 Point',
            'code'       => 'custom_15',
            'kill_point' => 2.00,
            'status'     => true,
        ]);
        $pointSystem->rules()->create(['placement' => 1, 'placement_points' => 15]);
        $pointSystem->rules()->create(['placement' => 2, 'placement_points' => 10]);

        Sanctum::actingAs($this->organizer);

        $response = $this->postJson('/api/v1/matches/results', [
            'match_id' => $this->match->id,
            'results'  => [
                [
                    'team_id'        => $this->team1->id,
                    'rank'           => 1,
                    'kills'          => 5,
                    'bonus_points'   => 1,
                    'penalty_points' => 0,
                    'survival_time'  => 1200,
                    'players'        => [
                        [
                            'player_id'     => $this->player1->id,
                            'kills'         => 5,
                            'damage'        => 600,
                            'survival_time' => 1200,
                        ],
                    ],
                ],
                [
                    'team_id'        => $this->team2->id,
                    'rank'           => 2,
                    'kills'          => 2,
                    'bonus_points'   => 0,
                    'penalty_points' => 1,
                    'survival_time'  => 1000,
                    'players'        => [
                        [
                            'player_id'     => $this->player2->id,
                            'kills'         => 2,
                            'damage'        => 300,
                            'survival_time' => 1000,
                        ],
                    ],
                ],
            ],
        ]);

        $response->assertStatus(201)
            ->assertJson([
                'success' => true,
                'message' => 'Match results submitted successfully.',
            ]);

        // Verify match_results DB values
        // Team 1: rank 1 => 15 placement, 5 * 2 = 10 kill, 1 bonus => 26 total
        $this->assertDatabaseHas('match_results', [
            'match_id'         => $this->match->id,
            'team_id'          => $this->team1->id,
            'rank'             => 1,
            'placement_points' => 15,
            'kill_points'      => 10,
            'bonus_points'     => 1,
            'penalty_points'   => 0,
            'total_points'     => 26,
            'kills'            => 5,
        ]);

        // Team 2: rank 2 => 10 placement, 2 * 2 = 4 kill, -1 penalty => 13 total
        $this->assertDatabaseHas('match_results', [
            'match_id'         => $this->match->id,
            'team_id'          => $this->team2->id,
            'rank'             => 2,
            'placement_points' => 10,
            'kill_points'      => 4,
            'bonus_points'     => 0,
            'penalty_points'   => 1,
            'total_points'     => 13,
            'kills'            => 2,
        ]);

        // Verify player_results DB values
        $this->assertDatabaseHas('player_results', [
            'match_id'  => $this->match->id,
            'team_id'   => $this->team1->id,
            'player_id' => $this->player1->id,
            'kills'     => 5,
            'damage'    => 600,
        ]);

        // Verify match status changed to completed
        $this->assertDatabaseHas('matches', [
            'id'     => $this->match->id,
            'status' => 'completed',
        ]);
    }

    public function test_organizer_can_submit_results_with_global_default_point_system(): void
    {
        // Global default point system
        $pointSystem = PointSystem::create([
            'group_id'   => null,
            'name'       => 'Default 10 Point',
            'code'       => 'default_10',
            'kill_point' => 1.00,
            'is_default' => true,
            'status'     => true,
        ]);
        $pointSystem->rules()->create(['placement' => 1, 'placement_points' => 10]);

        Sanctum::actingAs($this->organizer);

        $response = $this->postJson('/api/v1/matches/results', [
            'match_id' => $this->match->id,
            'results'  => [
                [
                    'team_id'        => $this->team1->id,
                    'rank'           => 1,
                    'kills'          => 3,
                    'bonus_points'   => 0,
                    'penalty_points' => 0,
                ],
            ],
        ]);

        $response->assertStatus(201);

        // Team 1: rank 1 => 10 placement, 3 * 1 = 3 kill => 13 total
        $this->assertDatabaseHas('match_results', [
            'match_id'         => $this->match->id,
            'team_id'          => $this->team1->id,
            'rank'             => 1,
            'placement_points' => 10,
            'kill_points'      => 3,
            'total_points'     => 13,
        ]);
    }

    public function test_non_organizer_cannot_submit_results(): void
    {
        Sanctum::actingAs($this->otherUser);

        $response = $this->postJson('/api/v1/matches/results', [
            'match_id' => $this->match->id,
            'results'  => [
                [
                    'team_id' => $this->team1->id,
                    'rank'    => 1,
                ],
            ],
        ]);

        $response->assertStatus(403);
    }

    public function test_cannot_submit_results_for_team_not_in_group(): void
    {
        $unassignedTeam = Team::create([
            'name'       => 'Unassigned Team',
            'created_by' => $this->organizer->id,
        ]);

        Sanctum::actingAs($this->organizer);

        $response = $this->postJson('/api/v1/matches/results', [
            'match_id' => $this->match->id,
            'results'  => [
                [
                    'team_id' => $unassignedTeam->id,
                    'rank'    => 1,
                ],
            ],
        ]);

        $response->assertStatus(400)
            ->assertJson([
                'success' => false,
                'message' => 'This team is not assigned to the parent group of this match.',
            ]);
    }

    public function test_cannot_submit_results_for_player_not_in_team(): void
    {
        $foreignPlayer = Player::create([
            'team_id' => $this->team2->id, // belongs to team 2
            'name'    => 'Foreign Player',
        ]);

        Sanctum::actingAs($this->organizer);

        $response = $this->postJson('/api/v1/matches/results', [
            'match_id' => $this->match->id,
            'results'  => [
                [
                    'team_id' => $this->team1->id,
                    'rank'    => 1,
                    'players' => [
                        [
                            'player_id' => $foreignPlayer->id, // but submitted under team 1
                        ],
                    ],
                ],
            ],
        ]);

        $response->assertStatus(400)
            ->assertJson([
                'success' => false,
                'message' => "Player ID {$foreignPlayer->id} does not belong to team ID {$this->team1->id}.",
            ]);
    }

    public function test_can_view_submitted_results(): void
    {
        // Set up results
        $pointSystem = PointSystem::create([
            'group_id'   => $this->group->id,
            'name'       => 'Custom 15 Point',
            'code'       => 'custom_15',
            'kill_point' => 1.00,
            'status'     => true,
        ]);
        $pointSystem->rules()->create(['placement' => 1, 'placement_points' => 15]);

        Sanctum::actingAs($this->organizer);
        $this->postJson('/api/v1/matches/results', [
            'match_id' => $this->match->id,
            'results'  => [
                [
                    'team_id' => $this->team1->id,
                    'rank'    => 1,
                    'kills'   => 5,
                    'players' => [
                        [
                            'player_id' => $this->player1->id,
                            'kills'     => 5,
                        ],
                    ],
                ],
            ],
        ]);

        // Any authenticated user can view results
        Sanctum::actingAs($this->otherUser);

        $response = $this->postJson('/api/v1/matches/results/show', [
            'match_id' => $this->match->id,
        ]);

        $response->assertStatus(200)
            ->assertJson([
                'success' => true,
            ])
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.team_name', 'Alpha Esports')
            ->assertJsonPath('data.0.placement_points', 15)
            ->assertJsonPath('data.0.total_points', 20)
            ->assertJsonPath('data.0.players.0.player_name', 'Alpha Player 1');
    }

    public function test_organizer_can_delete_results(): void
    {
        // Submit first
        $pointSystem = PointSystem::create([
            'group_id'   => null,
            'name'       => 'Default 10 Point',
            'code'       => 'default_10',
            'kill_point' => 1.00,
            'is_default' => true,
            'status'     => true,
        ]);
        $pointSystem->rules()->create(['placement' => 1, 'placement_points' => 10]);

        Sanctum::actingAs($this->organizer);
        $this->postJson('/api/v1/matches/results', [
            'match_id' => $this->match->id,
            'results'  => [
                [
                    'team_id' => $this->team1->id,
                    'rank'    => 1,
                ],
            ],
        ]);

        $this->assertDatabaseHas('match_results', ['match_id' => $this->match->id]);

        // Delete results
        $response = $this->postJson('/api/v1/matches/results/delete', [
            'match_id' => $this->match->id,
        ]);

        $response->assertStatus(200)
            ->assertJson([
                'success' => true,
                'message' => 'Match results deleted successfully.',
            ]);

        $this->assertDatabaseMissing('match_results', ['match_id' => $this->match->id]);

        // Verify match status reverted
        $this->assertDatabaseHas('matches', [
            'id'     => $this->match->id,
            'status' => 'scheduled',
        ]);
    }
}
