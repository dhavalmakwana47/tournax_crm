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
use App\Enums\MatchTeamStatus;
use App\Models\Game;
use App\Models\Round;
use App\Models\Stage;
use App\Models\Tournament;
use App\Models\TournamentTeam;
use App\Models\Team;
use App\Models\Group;
use App\Models\GameMatch;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class MatchApiTest extends TestCase
{
    use RefreshDatabase;

    private User $organizer;
    private User $otherUser;
    private Game $game;
    private Tournament $tournament;
    private Stage $stage;
    private Round $round;
    private Group $group;
    private Team $team;
    private Team $otherGroupTeam;
    private Team $unregisteredTeam;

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
            'number_of_groups' => 2,
            'status'           => RoundStatus::Pending,
        ]);

        $this->group = Group::create([
            'round_id'      => $this->round->id,
            'name'          => 'Group A',
            'display_order' => 1,
            'status'        => GroupStatus::Pending,
        ]);

        $this->team = Team::create([
            'name'       => 'Alpha Esports',
            'short_name' => 'AES',
            'country'    => 'US',
            'created_by' => $this->organizer->id,
        ]);

        TournamentTeam::create([
            'tournament_id' => $this->tournament->id,
            'team_id'       => $this->team->id,
            'seed'          => 1,
            'status'        => TournamentTeamStatus::Approved,
            'registered_at' => now(),
        ]);

        // Assign the team to the group
        $this->group->teams()->attach($this->team->id, ['joined_at' => now()]);

        // A second team registered to the tournament but not assigned to this group
        $this->otherGroupTeam = Team::create([
            'name'       => 'Beta Esports',
            'short_name' => 'BES',
            'country'    => 'US',
            'created_by' => $this->organizer->id,
        ]);

        TournamentTeam::create([
            'tournament_id' => $this->tournament->id,
            'team_id'       => $this->otherGroupTeam->id,
            'seed'          => 2,
            'status'        => TournamentTeamStatus::Approved,
            'registered_at' => now(),
        ]);

        // Unregistered team
        $this->unregisteredTeam = Team::create([
            'name'       => 'Unregistered Team',
            'short_name' => 'UNR',
            'country'    => 'US',
            'created_by' => $this->organizer->id,
        ]);
    }

    public function test_organizer_can_create_match(): void
    {
        Sanctum::actingAs($this->organizer);

        $response = $this->postJson('/api/v1/matches', [
            'group_id'     => $this->group->id,
            'match_number' => 1,
            'name'         => 'Match 1',
            'map'          => 'Erangel',
            'scheduled_at' => '2025-07-10 11:00:00',
            'status'       => 'scheduled',
        ]);

        $response->assertStatus(201)
            ->assertJson([
                'success' => true,
                'message' => 'Match created.',
            ])
            ->assertJsonStructure([
                'success',
                'message',
                'data' => [
                    'id',
                    'group_id',
                    'match_number',
                    'name',
                    'map',
                    'scheduled_at',
                    'started_at',
                    'ended_at',
                    'status',
                    'created_at',
                ],
            ]);

        $this->assertDatabaseHas('matches', [
            'group_id'     => $this->group->id,
            'match_number' => 1,
            'name'         => 'Match 1',
            'map'          => 'Erangel',
            'status'       => 'scheduled',
        ]);
    }

    public function test_non_organizer_cannot_create_match(): void
    {
        Sanctum::actingAs($this->otherUser);

        $response = $this->postJson('/api/v1/matches', [
            'group_id'     => $this->group->id,
            'match_number' => 1,
            'name'         => 'Match 1',
        ]);

        $response->assertStatus(403);
    }

    public function test_any_authenticated_user_can_list_matches(): void
    {
        GameMatch::create([
            'group_id'     => $this->group->id,
            'match_number' => 1,
            'name'         => 'Match 1',
            'status'       => MatchStatus::Scheduled,
        ]);

        Sanctum::actingAs($this->otherUser);

        $response = $this->postJson('/api/v1/matches/list', [
            'group_id' => $this->group->id,
        ]);

        $response->assertStatus(200)
            ->assertJson([
                'success' => true,
            ])
            ->assertJsonCount(1, 'data');
    }

    public function test_any_authenticated_user_can_show_match(): void
    {
        $match = GameMatch::create([
            'group_id'     => $this->group->id,
            'match_number' => 1,
            'name'         => 'Match 1',
            'status'       => MatchStatus::Scheduled,
        ]);

        Sanctum::actingAs($this->otherUser);

        $response = $this->postJson('/api/v1/matches/show', [
            'match_id' => $match->id,
        ]);

        $response->assertStatus(200)
            ->assertJson([
                'success' => true,
                'data' => [
                    'id'           => $match->id,
                    'match_number' => 1,
                    'name'         => 'Match 1',
                    'status'       => 'scheduled',
                ],
            ]);
    }

    public function test_organizer_can_update_match(): void
    {
        $match = GameMatch::create([
            'group_id'     => $this->group->id,
            'match_number' => 1,
            'name'         => 'Match 1',
            'status'       => MatchStatus::Scheduled,
        ]);

        Sanctum::actingAs($this->organizer);

        $response = $this->postJson('/api/v1/matches/update', [
            'match_id'     => $match->id,
            'name'         => 'Updated Match 1',
            'match_number' => 2,
            'map'          => 'Miramar',
            'status'       => 'live',
        ]);

        $response->assertStatus(200)
            ->assertJson([
                'success' => true,
                'message' => 'Match updated.',
                'data' => [
                    'id'           => $match->id,
                    'name'         => 'Updated Match 1',
                    'match_number' => 2,
                    'map'          => 'Miramar',
                    'status'       => 'live',
                ],
            ]);

        $this->assertDatabaseHas('matches', [
            'id'           => $match->id,
            'name'         => 'Updated Match 1',
            'match_number' => 2,
            'map'          => 'Miramar',
            'status'       => 'live',
        ]);
    }

    public function test_non_organizer_cannot_update_match(): void
    {
        $match = GameMatch::create([
            'group_id'     => $this->group->id,
            'match_number' => 1,
            'name'         => 'Match 1',
            'status'       => MatchStatus::Scheduled,
        ]);

        Sanctum::actingAs($this->otherUser);

        $response = $this->postJson('/api/v1/matches/update', [
            'match_id' => $match->id,
            'name'     => 'Hack Match',
        ]);

        $response->assertStatus(403);
    }

    public function test_organizer_can_delete_match(): void
    {
        $match = GameMatch::create([
            'group_id'     => $this->group->id,
            'match_number' => 1,
            'name'         => 'Match 1',
            'status'       => MatchStatus::Scheduled,
        ]);

        Sanctum::actingAs($this->organizer);

        $response = $this->postJson('/api/v1/matches/delete', [
            'match_id' => $match->id,
        ]);

        $response->assertStatus(200)
            ->assertJson([
                'success' => true,
                'message' => 'Match deleted.',
            ]);

        $this->assertDatabaseMissing('matches', [
            'id' => $match->id,
        ]);
    }

    public function test_non_organizer_cannot_delete_match(): void
    {
        $match = GameMatch::create([
            'group_id'     => $this->group->id,
            'match_number' => 1,
            'name'         => 'Match 1',
            'status'       => MatchStatus::Scheduled,
        ]);

        Sanctum::actingAs($this->otherUser);

        $response = $this->postJson('/api/v1/matches/delete', [
            'match_id' => $match->id,
        ]);

        $response->assertStatus(403);
    }

    public function test_organizer_can_assign_group_team_to_match(): void
    {
        $match = GameMatch::create([
            'group_id'     => $this->group->id,
            'match_number' => 1,
            'name'         => 'Match 1',
            'status'       => MatchStatus::Scheduled,
        ]);

        Sanctum::actingAs($this->organizer);

        $response = $this->postJson('/api/v1/matches/add-team', [
            'match_id' => $match->id,
            'team_id'  => $this->team->id,
            'slot'     => 1,
            'lane'     => 'Top Lane',
        ]);

        $response->assertStatus(200)
            ->assertJson([
                'success' => true,
                'message' => 'Team added to match.',
            ]);

        $this->assertDatabaseHas('match_team', [
            'match_id' => $match->id,
            'team_id'  => $this->team->id,
            'slot'     => 1,
            'lane'     => 'Top Lane',
            'status'   => 'confirmed',
        ]);
    }

    public function test_organizer_cannot_assign_non_group_team_to_match(): void
    {
        $match = GameMatch::create([
            'group_id'     => $this->group->id,
            'match_number' => 1,
            'name'         => 'Match 1',
            'status'       => MatchStatus::Scheduled,
        ]);

        Sanctum::actingAs($this->organizer);

        // $this->otherGroupTeam is registered in the tournament but not assigned to the parent group
        $response = $this->postJson('/api/v1/matches/add-team', [
            'match_id' => $match->id,
            'team_id'  => $this->otherGroupTeam->id,
        ]);

        $response->assertStatus(400)
            ->assertJson([
                'success' => false,
                'message' => 'This team is not assigned to the parent group of this match.',
            ]);
    }

    public function test_organizer_cannot_assign_unregistered_team_to_match(): void
    {
        $match = GameMatch::create([
            'group_id'     => $this->group->id,
            'match_number' => 1,
            'name'         => 'Match 1',
            'status'       => MatchStatus::Scheduled,
        ]);

        Sanctum::actingAs($this->organizer);

        $response = $this->postJson('/api/v1/matches/add-team', [
            'match_id' => $match->id,
            'team_id'  => $this->unregisteredTeam->id,
        ]);

        $response->assertStatus(400)
            ->assertJson([
                'success' => false,
                'message' => 'This team is not registered in the tournament.',
            ]);
    }

    public function test_organizer_can_remove_team_from_match(): void
    {
        $match = GameMatch::create([
            'group_id'     => $this->group->id,
            'match_number' => 1,
            'name'         => 'Match 1',
            'status'       => MatchStatus::Scheduled,
        ]);

        $match->teams()->attach($this->team->id, ['slot' => 1, 'lane' => 'Top Lane', 'status' => MatchTeamStatus::Confirmed->value]);

        Sanctum::actingAs($this->organizer);

        $response = $this->postJson('/api/v1/matches/remove-team', [
            'match_id' => $match->id,
            'team_id'  => $this->team->id,
        ]);

        $response->assertStatus(200)
            ->assertJson([
                'success' => true,
                'message' => 'Team removed from match.',
            ]);

        $this->assertDatabaseMissing('match_team', [
            'match_id' => $match->id,
            'team_id'  => $this->team->id,
        ]);
    }

    public function test_match_teams_are_ordered_by_slot_number(): void
    {
        $match = GameMatch::create([
            'group_id'     => $this->group->id,
            'match_number' => 1,
            'name'         => 'Match 1',
            'status'       => MatchStatus::Scheduled,
        ]);

        // Create two extra teams
        $team2 = Team::create([
            'name'       => 'Beta Esports 2',
            'short_name' => 'BE2',
            'country'    => 'US',
            'created_by' => $this->organizer->id,
        ]);
        $team3 = Team::create([
            'name'       => 'Gamma Esports 3',
            'short_name' => 'GE3',
            'country'    => 'US',
            'created_by' => $this->organizer->id,
        ]);

        // Assign to the group
        $this->group->teams()->attach($team2->id, ['joined_at' => now()]);
        $this->group->teams()->attach($team3->id, ['joined_at' => now()]);

        // Attach to the match with unordered slot numbers:
        // $this->team => slot 3
        // $team2 => slot 1
        // $team3 => slot 2
        $match->teams()->attach($this->team->id, ['slot' => 3, 'status' => MatchTeamStatus::Confirmed->value]);
        $match->teams()->attach($team2->id, ['slot' => 1, 'status' => MatchTeamStatus::Confirmed->value]);
        $match->teams()->attach($team3->id, ['slot' => 2, 'status' => MatchTeamStatus::Confirmed->value]);

        Sanctum::actingAs($this->otherUser);

        $response = $this->postJson('/api/v1/matches/show', [
            'match_id' => $match->id,
        ]);

        $response->assertStatus(200);

        $teams = $response->json('data.teams');

        $this->assertCount(3, $teams);
        $this->assertEquals($team2->id, $teams[0]['id']); // slot 1
        $this->assertEquals($team3->id, $teams[1]['id']); // slot 2
        $this->assertEquals($this->team->id, $teams[2]['id']); // slot 3
    }
}

