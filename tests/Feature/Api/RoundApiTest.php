<?php

declare(strict_types=1);

namespace Tests\Feature\Api;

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
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class RoundApiTest extends TestCase
{
    use RefreshDatabase;

    private User $organizer;
    private User $otherUser;
    private Game $game;
    private Tournament $tournament;
    private Stage $stage;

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
    }

    public function test_organizer_can_create_round_with_explicit_round_number(): void
    {
        Sanctum::actingAs($this->organizer);

        $response = $this->postJson('/api/v1/rounds', [
            'stage_id'         => $this->stage->id,
            'name'             => 'Round 1',
            'round_number'     => 1,
            'number_of_groups' => 2,
        ]);

        $response->assertStatus(201)
            ->assertJson([
                'success' => true,
                'message' => 'Round created.',
            ])
            ->assertJsonStructure([
                'success',
                'message',
                'data' => [
                    'id',
                    'stage_id',
                    'name',
                    'round_number',
                    'number_of_groups',
                    'status',
                    'created_at',
                ],
            ]);

        $this->assertDatabaseHas('rounds', [
            'stage_id'         => $this->stage->id,
            'name'             => 'Round 1',
            'round_number'     => 1,
            'number_of_groups' => 2,
            'status'           => 'pending',
        ]);
    }

    public function test_organizer_can_create_round_with_auto_round_number(): void
    {
        Sanctum::actingAs($this->organizer);

        // First round
        $this->postJson('/api/v1/rounds', [
            'stage_id' => $this->stage->id,
            'name'     => 'Round 1',
        ]);

        // Second round (auto round number should be 2)
        $response = $this->postJson('/api/v1/rounds', [
            'stage_id' => $this->stage->id,
            'name'     => 'Round 2',
        ]);

        $response->assertStatus(201);
        $this->assertDatabaseHas('rounds', [
            'stage_id'     => $this->stage->id,
            'name'         => 'Round 2',
            'round_number' => 2,
        ]);
    }

    public function test_non_organizer_cannot_create_round(): void
    {
        Sanctum::actingAs($this->otherUser);

        $response = $this->postJson('/api/v1/rounds', [
            'stage_id' => $this->stage->id,
            'name'     => 'Round 1',
        ]);

        $response->assertStatus(403);
    }

    public function test_any_authenticated_user_can_list_rounds(): void
    {
        Round::create([
            'stage_id'         => $this->stage->id,
            'name'             => 'Round 1',
            'round_number'     => 1,
            'number_of_groups' => 1,
            'status'           => RoundStatus::Pending,
        ]);

        Sanctum::actingAs($this->otherUser);

        $response = $this->postJson('/api/v1/rounds/list', [
            'stage_id' => $this->stage->id,
        ]);

        $response->assertStatus(200)
            ->assertJson([
                'success' => true,
            ])
            ->assertJsonCount(1, 'data');
    }

    public function test_any_authenticated_user_can_show_round(): void
    {
        $round = Round::create([
            'stage_id'         => $this->stage->id,
            'name'             => 'Round 1',
            'round_number'     => 1,
            'number_of_groups' => 1,
            'status'           => RoundStatus::Pending,
        ]);

        Sanctum::actingAs($this->otherUser);

        $response = $this->postJson('/api/v1/rounds/show', [
            'round_id' => $round->id,
        ]);

        $response->assertStatus(200)
            ->assertJson([
                'success' => true,
                'data' => [
                    'id'               => $round->id,
                    'name'             => 'Round 1',
                    'round_number'     => 1,
                    'number_of_groups' => 1,
                    'status'           => 'pending',
                ],
            ]);
    }

    public function test_organizer_can_update_round(): void
    {
        $round = Round::create([
            'stage_id'         => $this->stage->id,
            'name'             => 'Round 1',
            'round_number'     => 1,
            'number_of_groups' => 1,
            'status'           => RoundStatus::Pending,
        ]);

        Sanctum::actingAs($this->organizer);

        $response = $this->postJson('/api/v1/rounds/update', [
            'round_id'         => $round->id,
            'name'             => 'Updated Round 1',
            'round_number'     => 2,
            'number_of_groups' => 3,
            'status'           => 'active',
        ]);

        $response->assertStatus(200)
            ->assertJson([
                'success' => true,
                'message' => 'Round updated.',
                'data' => [
                    'id'               => $round->id,
                    'name'             => 'Updated Round 1',
                    'round_number'     => 2,
                    'number_of_groups' => 3,
                    'status'           => 'active',
                ],
            ]);

        $this->assertDatabaseHas('rounds', [
            'id'               => $round->id,
            'name'             => 'Updated Round 1',
            'round_number'     => 2,
            'number_of_groups' => 3,
            'status'           => 'active',
        ]);
    }

    public function test_non_organizer_cannot_update_round(): void
    {
        $round = Round::create([
            'stage_id'         => $this->stage->id,
            'name'             => 'Round 1',
            'round_number'     => 1,
            'number_of_groups' => 1,
            'status'           => RoundStatus::Pending,
        ]);

        Sanctum::actingAs($this->otherUser);

        $response = $this->postJson('/api/v1/rounds/update', [
            'round_id' => $round->id,
            'name'     => 'Hack Round',
        ]);

        $response->assertStatus(403);
    }

    public function test_organizer_can_delete_round(): void
    {
        $round = Round::create([
            'stage_id'         => $this->stage->id,
            'name'             => 'Round 1',
            'round_number'     => 1,
            'number_of_groups' => 1,
            'status'           => RoundStatus::Pending,
        ]);

        Sanctum::actingAs($this->organizer);

        $response = $this->postJson('/api/v1/rounds/delete', [
            'round_id' => $round->id,
        ]);

        $response->assertStatus(200)
            ->assertJson([
                'success' => true,
                'message' => 'Round deleted.',
            ]);

        $this->assertDatabaseMissing('rounds', [
            'id' => $round->id,
        ]);
    }

    public function test_non_organizer_cannot_delete_round(): void
    {
        $round = Round::create([
            'stage_id'         => $this->stage->id,
            'name'             => 'Round 1',
            'round_number'     => 1,
            'number_of_groups' => 1,
            'status'           => RoundStatus::Pending,
        ]);

        Sanctum::actingAs($this->otherUser);

        $response = $this->postJson('/api/v1/rounds/delete', [
            'round_id' => $round->id,
        ]);

        $response->assertStatus(403);
    }
}
