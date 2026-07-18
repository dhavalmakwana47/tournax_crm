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
use App\Models\Game;
use App\Models\Round;
use App\Models\Stage;
use App\Models\Tournament;
use App\Models\TournamentTeam;
use App\Models\Team;
use App\Models\Group;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class GroupApiTest extends TestCase
{
    use RefreshDatabase;

    private User $organizer;
    private User $otherUser;
    private Game $game;
    private Tournament $tournament;
    private Stage $stage;
    private Round $round;
    private Team $team;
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

        $this->unregisteredTeam = Team::create([
            'name'       => 'Unregistered Team',
            'short_name' => 'UNR',
            'country'    => 'US',
            'created_by' => $this->organizer->id,
        ]);
    }

    public function test_organizer_can_create_group_with_explicit_display_order(): void
    {
        Sanctum::actingAs($this->organizer);

        $response = $this->postJson('/api/v1/groups', [
            'round_id'      => $this->round->id,
            'name'          => 'Group A',
            'display_order' => 1,
            'status'        => 'pending',
        ]);

        $response->assertStatus(201)
            ->assertJson([
                'success' => true,
                'message' => 'Group created.',
            ])
            ->assertJsonStructure([
                'success',
                'message',
                'data' => [
                    'id',
                    'round_id',
                    'name',
                    'display_order',
                    'status',
                    'created_at',
                ],
            ]);

        $this->assertDatabaseHas('groups', [
            'round_id'      => $this->round->id,
            'name'          => 'Group A',
            'display_order' => 1,
            'status'        => 'pending',
        ]);
    }

    public function test_organizer_can_create_group_with_auto_display_order(): void
    {
        Sanctum::actingAs($this->organizer);

        // First group
        $this->postJson('/api/v1/groups', [
            'round_id' => $this->round->id,
            'name'     => 'Group A',
        ]);

        // Second group (auto display order should be 2)
        $response = $this->postJson('/api/v1/groups', [
            'round_id' => $this->round->id,
            'name'     => 'Group B',
        ]);

        $response->assertStatus(201);
        $this->assertDatabaseHas('groups', [
            'round_id'      => $this->round->id,
            'name'          => 'Group B',
            'display_order' => 2,
        ]);
    }

    public function test_non_organizer_cannot_create_group(): void
    {
        Sanctum::actingAs($this->otherUser);

        $response = $this->postJson('/api/v1/groups', [
            'round_id' => $this->round->id,
            'name'     => 'Group A',
        ]);

        $response->assertStatus(403);
    }

    public function test_any_authenticated_user_can_list_groups(): void
    {
        Group::create([
            'round_id'      => $this->round->id,
            'name'          => 'Group A',
            'display_order' => 1,
            'status'        => GroupStatus::Pending,
        ]);

        Sanctum::actingAs($this->otherUser);

        $response = $this->postJson('/api/v1/groups/list', [
            'round_id' => $this->round->id,
        ]);

        $response->assertStatus(200)
            ->assertJson([
                'success' => true,
            ])
            ->assertJsonCount(1, 'data');
    }

    public function test_any_authenticated_user_can_show_group(): void
    {
        $group = Group::create([
            'round_id'      => $this->round->id,
            'name'          => 'Group A',
            'display_order' => 1,
            'status'        => GroupStatus::Pending,
        ]);

        Sanctum::actingAs($this->otherUser);

        $response = $this->postJson('/api/v1/groups/show', [
            'group_id' => $group->id,
        ]);

        $response->assertStatus(200)
            ->assertJson([
                'success' => true,
                'data' => [
                    'id'            => $group->id,
                    'name'          => 'Group A',
                    'display_order' => 1,
                    'status'        => 'pending',
                ],
            ]);
    }

    public function test_organizer_can_update_group(): void
    {
        $group = Group::create([
            'round_id'      => $this->round->id,
            'name'          => 'Group A',
            'display_order' => 1,
            'status'        => GroupStatus::Pending,
        ]);

        Sanctum::actingAs($this->organizer);

        $response = $this->postJson('/api/v1/groups/update', [
            'group_id'      => $group->id,
            'name'          => 'Group AA',
            'display_order' => 3,
            'status'        => 'active',
        ]);

        $response->assertStatus(200)
            ->assertJson([
                'success' => true,
                'message' => 'Group updated.',
                'data' => [
                    'id'            => $group->id,
                    'name'          => 'Group AA',
                    'display_order' => 3,
                    'status'        => 'active',
                ],
            ]);

        $this->assertDatabaseHas('groups', [
            'id'            => $group->id,
            'name'          => 'Group AA',
            'display_order' => 3,
            'status'        => 'active',
        ]);
    }

    public function test_non_organizer_cannot_update_group(): void
    {
        $group = Group::create([
            'round_id'      => $this->round->id,
            'name'          => 'Group A',
            'display_order' => 1,
            'status'        => GroupStatus::Pending,
        ]);

        Sanctum::actingAs($this->otherUser);

        $response = $this->postJson('/api/v1/groups/update', [
            'group_id' => $group->id,
            'name'     => 'Hack Group',
        ]);

        $response->assertStatus(403);
    }

    public function test_organizer_can_delete_group(): void
    {
        $group = Group::create([
            'round_id'      => $this->round->id,
            'name'          => 'Group A',
            'display_order' => 1,
            'status'        => GroupStatus::Pending,
        ]);

        Sanctum::actingAs($this->organizer);

        $response = $this->postJson('/api/v1/groups/delete', [
            'group_id' => $group->id,
        ]);

        $response->assertStatus(200)
            ->assertJson([
                'success' => true,
                'message' => 'Group deleted.',
            ]);

        $this->assertDatabaseMissing('groups', [
            'id' => $group->id,
        ]);
    }

    public function test_non_organizer_cannot_delete_group(): void
    {
        $group = Group::create([
            'round_id'      => $this->round->id,
            'name'          => 'Group A',
            'display_order' => 1,
            'status'        => GroupStatus::Pending,
        ]);

        Sanctum::actingAs($this->otherUser);

        $response = $this->postJson('/api/v1/groups/delete', [
            'group_id' => $group->id,
        ]);

        $response->assertStatus(403);
    }

    public function test_organizer_can_assign_registered_team_to_group(): void
    {
        $group = Group::create([
            'round_id'      => $this->round->id,
            'name'          => 'Group A',
            'display_order' => 1,
            'status'        => GroupStatus::Pending,
        ]);

        Sanctum::actingAs($this->organizer);

        $response = $this->postJson('/api/v1/groups/add-team', [
            'group_id' => $group->id,
            'team_id'  => $this->team->id,
            'seed'     => 1,
        ]);

        $response->assertStatus(200)
            ->assertJson([
                'success' => true,
                'message' => 'Team added to group.',
            ]);

        $this->assertDatabaseHas('group_team', [
            'group_id' => $group->id,
            'team_id'  => $this->team->id,
            'seed'     => 1,
        ]);
    }

    public function test_organizer_cannot_assign_unregistered_team_to_group(): void
    {
        $group = Group::create([
            'round_id'      => $this->round->id,
            'name'          => 'Group A',
            'display_order' => 1,
            'status'        => GroupStatus::Pending,
        ]);

        Sanctum::actingAs($this->organizer);

        $response = $this->postJson('/api/v1/groups/add-team', [
            'group_id' => $group->id,
            'team_id'  => $this->unregisteredTeam->id,
        ]);

        $response->assertStatus(400)
            ->assertJson([
                'success' => false,
                'message' => 'This team is not registered in the tournament.',
            ]);
    }

    public function test_organizer_can_remove_team_from_group(): void
    {
        $group = Group::create([
            'round_id'      => $this->round->id,
            'name'          => 'Group A',
            'display_order' => 1,
            'status'        => GroupStatus::Pending,
        ]);

        $group->teams()->attach($this->team->id, ['joined_at' => now()]);

        Sanctum::actingAs($this->organizer);

        $response = $this->postJson('/api/v1/groups/remove-team', [
            'group_id' => $group->id,
            'team_id'  => $this->team->id,
        ]);

        $response->assertStatus(200)
            ->assertJson([
                'success' => true,
                'message' => 'Team removed from group.',
            ]);

        $this->assertDatabaseMissing('group_team', [
            'group_id' => $group->id,
            'team_id'  => $this->team->id,
        ]);
    }

    public function test_organizer_cannot_create_group_beyond_limit(): void
    {
        Sanctum::actingAs($this->organizer);

        // Limit is 2 groups (defined in setUp)
        // Create first group
        $this->postJson('/api/v1/groups', [
            'round_id' => $this->round->id,
            'name'     => 'Group A',
        ])->assertStatus(201);

        // Create second group
        $this->postJson('/api/v1/groups', [
            'round_id' => $this->round->id,
            'name'     => 'Group B',
        ])->assertStatus(201);

        // Try to create third group (should fail)
        $response = $this->postJson('/api/v1/groups', [
            'round_id' => $this->round->id,
            'name'     => 'Group C',
        ]);

        $response->assertStatus(400)
            ->assertJson([
                'success' => false,
                'message' => 'Maximum group limit reached for this round.',
            ]);
    }
}
