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
use App\Models\Game;
use App\Models\Round;
use App\Models\Stage;
use App\Models\Tournament;
use App\Models\Group;
use App\Models\PointSystem;
use App\Models\PointSystemRule;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class PointSystemApiTest extends TestCase
{
    use RefreshDatabase;

    private User $organizer;
    private User $admin;
    private User $otherUser;
    private Game $game;
    private Tournament $tournament;
    private Stage $stage;
    private Round $round;
    private Group $group;

    protected function setUp(): void
    {
        parent::setUp();

        $this->organizer = User::factory()->create();
        $this->otherUser = User::factory()->create();
        $this->admin     = User::factory()->create();

        // Create Super Admin role and assign
        Role::create(['name' => 'Super Admin']);
        $this->admin->assignRole('Super Admin');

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
    }

    public function test_organizer_can_create_group_point_system_with_rules(): void
    {
        Sanctum::actingAs($this->organizer);

        $response = $this->postJson('/api/v1/point-systems', [
            'group_id'   => $this->group->id,
            'name'       => 'BGMI 10 Point',
            'code'       => 'bgmi_10',
            'kill_point' => 1.00,
            'rules'      => [
                ['placement' => 1, 'placement_points' => 10],
                ['placement' => 2, 'placement_points' => 6],
            ],
        ]);

        $response->assertStatus(201)
            ->assertJson([
                'success' => true,
                'message' => 'Point system created.',
            ])
            ->assertJsonStructure([
                'success',
                'message',
                'data' => [
                    'id',
                    'group_id',
                    'name',
                    'code',
                    'kill_point',
                    'rules' => [
                        '*' => ['id', 'placement', 'placement_points'],
                    ],
                ],
            ]);

        $this->assertDatabaseHas('point_systems', [
            'group_id'   => $this->group->id,
            'name'       => 'BGMI 10 Point',
            'code'       => 'bgmi_10',
            'kill_point' => 1.00,
        ]);

        $this->assertDatabaseHas('point_system_rules', [
            'placement'        => 1,
            'placement_points' => 10.00,
        ]);
    }

    public function test_organizer_cannot_create_global_default_point_system(): void
    {
        Sanctum::actingAs($this->organizer);

        $response = $this->postJson('/api/v1/point-systems', [
            'name'       => 'Global BGMI 10 Point',
            'code'       => 'bgmi_global',
            'kill_point' => 1.00,
            'is_default' => true,
            'rules'      => [
                ['placement' => 1, 'placement_points' => 10],
            ],
        ]);

        $response->assertStatus(403);
    }

    public function test_super_admin_can_create_global_default_point_system(): void
    {
        Sanctum::actingAs($this->admin);

        $response = $this->postJson('/api/v1/point-systems', [
            'name'       => 'Global BGMI 10 Point',
            'code'       => 'bgmi_global',
            'kill_point' => 1.00,
            'is_default' => true,
            'rules'      => [
                ['placement' => 1, 'placement_points' => 10],
            ],
        ]);

        $response->assertStatus(201);
        $this->assertDatabaseHas('point_systems', [
            'group_id'   => null,
            'name'       => 'Global BGMI 10 Point',
            'is_default' => true,
        ]);
    }

    public function test_any_authenticated_user_can_list_point_systems(): void
    {
        $pointSystem = PointSystem::create([
            'group_id'   => $this->group->id,
            'name'       => 'BGMI 10 Point',
            'code'       => 'bgmi_10',
            'kill_point' => 1.00,
            'status'     => true,
        ]);

        Sanctum::actingAs($this->otherUser);

        $response = $this->postJson('/api/v1/point-systems/list', [
            'group_id' => $this->group->id,
        ]);

        $response->assertStatus(200)
            ->assertJson([
                'success' => true,
            ])
            ->assertJsonCount(1, 'data');
    }

    public function test_any_authenticated_user_can_show_point_system(): void
    {
        $pointSystem = PointSystem::create([
            'group_id'   => $this->group->id,
            'name'       => 'BGMI 10 Point',
            'code'       => 'bgmi_10',
            'kill_point' => 1.00,
            'status'     => true,
        ]);

        Sanctum::actingAs($this->otherUser);

        $response = $this->postJson('/api/v1/point-systems/show', [
            'point_system_id' => $pointSystem->id,
        ]);

        $response->assertStatus(200)
            ->assertJson([
                'success' => true,
                'data' => [
                    'id'   => $pointSystem->id,
                    'name' => 'BGMI 10 Point',
                ],
            ]);
    }

    public function test_organizer_can_update_point_system_and_rules(): void
    {
        $pointSystem = PointSystem::create([
            'group_id'   => $this->group->id,
            'name'       => 'BGMI 10 Point',
            'code'       => 'bgmi_10',
            'kill_point' => 1.00,
            'status'     => true,
        ]);

        $pointSystem->rules()->create([
            'placement'        => 1,
            'placement_points' => 10,
        ]);

        Sanctum::actingAs($this->organizer);

        $response = $this->postJson('/api/v1/point-systems/update', [
            'point_system_id' => $pointSystem->id,
            'name'            => 'BGMI 15 Point',
            'kill_point'      => 2.00,
            'rules'           => [
                ['placement' => 1, 'placement_points' => 15],
                ['placement' => 2, 'placement_points' => 12],
            ],
        ]);

        $response->assertStatus(200)
            ->assertJson([
                'success' => true,
                'message' => 'Point system updated.',
            ]);

        $this->assertDatabaseHas('point_systems', [
            'id'         => $pointSystem->id,
            'name'       => 'BGMI 15 Point',
            'kill_point' => 2.00,
        ]);

        // Placement 1 points should be updated to 15, placement 2 should exist with 12
        $this->assertDatabaseHas('point_system_rules', [
            'point_system_id'  => $pointSystem->id,
            'placement'        => 1,
            'placement_points' => 15.00,
        ]);
        $this->assertDatabaseHas('point_system_rules', [
            'point_system_id'  => $pointSystem->id,
            'placement'        => 2,
            'placement_points' => 12.00,
        ]);
    }

    public function test_organizer_can_delete_point_system(): void
    {
        $pointSystem = PointSystem::create([
            'group_id'   => $this->group->id,
            'name'       => 'BGMI 10 Point',
            'code'       => 'bgmi_10',
            'kill_point' => 1.00,
            'status'     => true,
        ]);

        $rule = $pointSystem->rules()->create([
            'placement'        => 1,
            'placement_points' => 10,
        ]);

        Sanctum::actingAs($this->organizer);

        $response = $this->postJson('/api/v1/point-systems/delete', [
            'point_system_id' => $pointSystem->id,
        ]);

        $response->assertStatus(200);

        $this->assertDatabaseMissing('point_systems', ['id' => $pointSystem->id]);
        $this->assertDatabaseMissing('point_system_rules', ['id' => $rule->id]);
    }
}
