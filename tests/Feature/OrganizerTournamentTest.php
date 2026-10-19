<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Enums\PlayerRole;
use App\Models\GameMatch;
use App\Models\Group;
use App\Models\Player;
use App\Models\Round;
use App\Models\Stage;
use App\Models\Team;
use App\Models\Tournament;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class OrganizerTournamentTest extends TestCase
{
    use RefreshDatabase;

    private User $organizer;

    protected function setUp(): void
    {
        parent::setUp();

        Role::firstOrCreate(['name' => 'Organizer', 'guard_name' => 'web']);
        Role::firstOrCreate(['name' => 'Player', 'guard_name' => 'web']);

        $this->organizer = User::factory()->create();
        $this->organizer->assignRole('Organizer');
    }

    public function test_organizer_can_view_tournaments_index(): void
    {
        $response = $this->actingAs($this->organizer)->get('/organizer/tournaments');

        $response->assertStatus(200);
    }

    public function test_organizer_can_view_create_page(): void
    {
        $response = $this->actingAs($this->organizer)->get('/organizer/tournaments/create');

        $response->assertStatus(200);
    }

    public function test_organizer_can_create_tournament_matching_mobile_api_workflow(): void
    {
        $payload = [
            'name' => 'Web Championship S1',
            'description' => 'Top tier squad championship',
            'mode' => 'squad',
            'tournament_type' => 'battle_royale',
            'max_teams' => 16,
            'max_players_per_team' => 4,
            'start_date' => now()->addDays(2)->format('Y-m-d H:i:s'),
            'end_date' => now()->addDays(4)->format('Y-m-d H:i:s'),
            'check_in_enabled' => true,
            'allow_substitute' => true,
            'auto_qualify' => false,
            'leaderboard_type' => 'combined',
            'rules' => 'Fair play only. No emulators.',
            'status' => 'draft',
        ];

        $response = $this->actingAs($this->organizer)
            ->post('/organizer/tournaments', $payload);

        $response->assertRedirect('/organizer/tournaments');
        $response->assertSessionHas('success');

        $this->assertDatabaseHas('tournaments', [
            'name' => 'Web Championship S1',
            'mode' => 'squad',
            'tournament_type' => 'battle_royale',
            'max_teams' => 16,
            'max_players_per_team' => 4,
            'created_by' => $this->organizer->id,
            'status' => 'draft',
        ]);

        $tournament = Tournament::where('name', 'Web Championship S1')->first();
        $this->assertNotNull($tournament);

        $this->assertDatabaseHas('tournament_settings', [
            'tournament_id' => $tournament->id,
            'check_in_enabled' => true,
            'allow_substitute' => true,
            'auto_qualify' => false,
            'leaderboard_type' => 'combined',
            'rules' => 'Fair play only. No emulators.',
        ]);
    }

    public function test_non_organizer_cannot_access_tournament_creation(): void
    {
        $player = User::factory()->create();
        $player->assignRole('Player');

        $response = $this->actingAs($player)->get('/organizer/tournaments/create');

        $response->assertStatus(403);
    }

    public function test_organizer_can_view_edit_page(): void
    {
        $payload = [
            'name' => 'Original Tournament',
            'description' => 'Original description',
            'mode' => 'squad',
            'tournament_type' => 'battle_royale',
            'max_teams' => 16,
            'max_players_per_team' => 4,
            'start_date' => now()->addDays(2)->format('Y-m-d H:i:s'),
            'end_date' => now()->addDays(4)->format('Y-m-d H:i:s'),
            'status' => 'draft',
        ];

        $this->actingAs($this->organizer)->post('/organizer/tournaments', $payload);
        $tournament = Tournament::where('name', 'Original Tournament')->firstOrFail();

        $response = $this->actingAs($this->organizer)->get("/organizer/tournaments/{$tournament->id}/edit");
        $response->assertStatus(200);
    }

    public function test_organizer_can_update_tournament(): void
    {
        $payload = [
            'name' => 'Initial Tournament',
            'description' => 'Initial description',
            'mode' => 'squad',
            'tournament_type' => 'battle_royale',
            'max_teams' => 16,
            'max_players_per_team' => 4,
            'start_date' => now()->addDays(2)->format('Y-m-d H:i:s'),
            'end_date' => now()->addDays(4)->format('Y-m-d H:i:s'),
            'status' => 'draft',
        ];

        $this->actingAs($this->organizer)->post('/organizer/tournaments', $payload);
        $tournament = Tournament::where('name', 'Initial Tournament')->firstOrFail();

        $updatePayload = [
            'name' => 'Updated Championship Name',
            'description' => 'Updated championship description',
            'mode' => 'duo',
            'tournament_type' => 'knockout',
            'max_teams' => 32,
            'max_players_per_team' => 2,
            'start_date' => now()->addDays(5)->format('Y-m-d H:i:s'),
            'end_date' => now()->addDays(7)->format('Y-m-d H:i:s'),
            'check_in_enabled' => true,
            'allow_substitute' => false,
            'auto_qualify' => true,
            'leaderboard_type' => 'kills',
            'rules' => 'Updated rules content',
            'status' => 'published',
        ];

        $response = $this->actingAs($this->organizer)
            ->put("/organizer/tournaments/{$tournament->id}", $updatePayload);

        $response->assertRedirect("/organizer/tournaments/{$tournament->id}");
        $response->assertSessionHas('success');

        $this->assertDatabaseHas('tournaments', [
            'id' => $tournament->id,
            'name' => 'Updated Championship Name',
            'mode' => 'duo',
            'tournament_type' => 'knockout',
            'max_teams' => 32,
            'status' => 'published',
        ]);

        $this->assertDatabaseHas('tournament_settings', [
            'tournament_id' => $tournament->id,
            'check_in_enabled' => true,
            'auto_qualify' => true,
            'leaderboard_type' => 'kills',
            'rules' => 'Updated rules content',
        ]);
    }

    public function test_organizer_can_view_tournament_show_page(): void
    {
        $payload = [
            'name' => 'Show Test Tournament',
            'mode' => 'squad',
            'tournament_type' => 'battle_royale',
            'max_teams' => 16,
            'max_players_per_team' => 4,
            'start_date' => now()->addDays(2)->format('Y-m-d H:i:s'),
            'end_date' => now()->addDays(4)->format('Y-m-d H:i:s'),
            'status' => 'draft',
        ];

        $this->actingAs($this->organizer)->post('/organizer/tournaments', $payload);
        $tournament = Tournament::where('name', 'Show Test Tournament')->firstOrFail();

        $response = $this->actingAs($this->organizer)->get("/organizer/tournaments/{$tournament->id}");

        $response->assertStatus(200);
        $response->assertInertia(fn ($page) => $page
            ->component('Organizer/Tournaments/Show')
            ->has('tournament')
            ->has('stages')
            ->has('metadata')
        );
    }

    public function test_organizer_can_create_update_and_delete_stage(): void
    {
        $payload = [
            'name' => 'Stage Flow Tournament',
            'mode' => 'squad',
            'tournament_type' => 'battle_royale',
            'max_teams' => 16,
            'max_players_per_team' => 4,
            'start_date' => now()->addDays(2)->format('Y-m-d H:i:s'),
            'end_date' => now()->addDays(4)->format('Y-m-d H:i:s'),
            'status' => 'draft',
        ];

        $this->actingAs($this->organizer)->post('/organizer/tournaments', $payload);
        $tournament = Tournament::where('name', 'Stage Flow Tournament')->firstOrFail();

        // 1. Create Stage
        $stagePayload = [
            'tournament_id' => $tournament->id,
            'name' => 'Open Qualifiers',
            'stage_type' => 'qualifier',
            'order' => 1,
            'status' => 'pending',
        ];

        $response = $this->actingAs($this->organizer)->post('/organizer/stages', $stagePayload);
        $response->assertRedirect("/organizer/tournaments/{$tournament->id}");
        $response->assertSessionHas('success');

        $this->assertDatabaseHas('stages', [
            'tournament_id' => $tournament->id,
            'name' => 'Open Qualifiers',
            'stage_type' => 'qualifier',
            'order' => 1,
        ]);

        $stage = Stage::where('name', 'Open Qualifiers')->firstOrFail();

        // 2. Update Stage
        $updateStagePayload = [
            'stage_id' => $stage->id,
            'name' => 'Grand Final Stage',
            'stage_type' => 'grand_final',
            'order' => 2,
            'status' => 'active',
        ];

        $updateResponse = $this->actingAs($this->organizer)->put('/organizer/stages', $updateStagePayload);
        $updateResponse->assertRedirect("/organizer/tournaments/{$tournament->id}");
        $updateResponse->assertSessionHas('success');

        $this->assertDatabaseHas('stages', [
            'id' => $stage->id,
            'name' => 'Grand Final Stage',
            'stage_type' => 'grand_final',
            'order' => 2,
            'status' => 'active',
        ]);

        // 3. Delete Stage
        $deleteResponse = $this->actingAs($this->organizer)->delete('/organizer/stages', ['stage_id' => $stage->id]);
        $deleteResponse->assertRedirect("/organizer/tournaments/{$tournament->id}");
        $deleteResponse->assertSessionHas('success');

        $this->assertDatabaseMissing('stages', ['id' => $stage->id]);
    }

    public function test_organizer_can_create_update_and_delete_round(): void
    {
        $payload = [
            'name' => 'Round Flow Tournament',
            'mode' => 'squad',
            'tournament_type' => 'battle_royale',
            'max_teams' => 16,
            'max_players_per_team' => 4,
            'start_date' => now()->addDays(2)->format('Y-m-d H:i:s'),
            'end_date' => now()->addDays(4)->format('Y-m-d H:i:s'),
            'status' => 'draft',
        ];

        $this->actingAs($this->organizer)->post('/organizer/tournaments', $payload);
        $tournament = Tournament::where('name', 'Round Flow Tournament')->firstOrFail();

        $this->actingAs($this->organizer)->post('/organizer/stages', [
            'tournament_id' => $tournament->id,
            'name' => 'Phase 1',
            'stage_type' => 'qualifier',
            'order' => 1,
            'status' => 'pending',
        ]);
        $stage = Stage::where('name', 'Phase 1')->firstOrFail();

        // 1. Create Round
        $roundPayload = [
            'stage_id' => $stage->id,
            'name' => 'Round 1 Matches',
            'round_number' => 1,
            'number_of_groups' => 2,
            'status' => 'pending',
        ];

        $roundResponse = $this->actingAs($this->organizer)->post('/organizer/rounds', $roundPayload);
        $roundResponse->assertRedirect("/organizer/tournaments/{$tournament->id}");
        $roundResponse->assertSessionHas('success');

        $this->assertDatabaseHas('rounds', [
            'stage_id' => $stage->id,
            'name' => 'Round 1 Matches',
            'round_number' => 1,
            'number_of_groups' => 2,
            'status' => 'pending',
        ]);

        $round = Round::where('name', 'Round 1 Matches')->firstOrFail();

        // 2. Update Round
        $updateRoundPayload = [
            'round_id' => $round->id,
            'name' => 'Updated Round 1 - Knockouts',
            'round_number' => 1,
            'number_of_groups' => 4,
            'status' => 'active',
        ];

        $updateResponse = $this->actingAs($this->organizer)->put('/organizer/rounds', $updateRoundPayload);
        $updateResponse->assertRedirect("/organizer/tournaments/{$tournament->id}");
        $updateResponse->assertSessionHas('success');

        $this->assertDatabaseHas('rounds', [
            'id' => $round->id,
            'name' => 'Updated Round 1 - Knockouts',
            'number_of_groups' => 4,
            'status' => 'active',
        ]);

        // 3. Delete Round
        $deleteResponse = $this->actingAs($this->organizer)->delete('/organizer/rounds', ['round_id' => $round->id]);
        $deleteResponse->assertRedirect("/organizer/tournaments/{$tournament->id}");
        $deleteResponse->assertSessionHas('success');

        $this->assertDatabaseMissing('rounds', ['id' => $round->id]);
    }

    public function test_organizer_can_create_update_and_delete_group(): void
    {
        $payload = [
            'name' => 'Group Flow Tournament',
            'mode' => 'squad',
            'tournament_type' => 'battle_royale',
            'max_teams' => 16,
            'max_players_per_team' => 4,
            'start_date' => now()->addDays(2)->format('Y-m-d H:i:s'),
            'end_date' => now()->addDays(4)->format('Y-m-d H:i:s'),
            'status' => 'draft',
        ];

        $this->actingAs($this->organizer)->post('/organizer/tournaments', $payload);
        $tournament = Tournament::where('name', 'Group Flow Tournament')->firstOrFail();

        $this->actingAs($this->organizer)->post('/organizer/stages', [
            'tournament_id' => $tournament->id,
            'name' => 'Stage 1',
            'stage_type' => 'qualifier',
            'order' => 1,
            'status' => 'pending',
        ]);
        $stage = Stage::where('name', 'Stage 1')->firstOrFail();

        $this->actingAs($this->organizer)->post('/organizer/rounds', [
            'stage_id' => $stage->id,
            'name' => 'Round 1',
            'round_number' => 1,
            'number_of_groups' => 2,
            'status' => 'pending',
        ]);
        $round = Round::where('name', 'Round 1')->firstOrFail();

        // 1. Create Group
        $groupPayload = [
            'round_id' => $round->id,
            'name' => 'Group Alpha',
            'display_order' => 1,
            'status' => 'pending',
        ];

        $createResponse = $this->actingAs($this->organizer)->post('/organizer/groups', $groupPayload);
        $createResponse->assertRedirect("/organizer/tournaments/{$tournament->id}");
        $createResponse->assertSessionHas('success');

        $this->assertDatabaseHas('groups', [
            'round_id' => $round->id,
            'name' => 'Group Alpha',
            'display_order' => 1,
            'status' => 'pending',
        ]);

        $group = Group::where('name', 'Group Alpha')->firstOrFail();

        // 2. Update Group
        $updateGroupPayload = [
            'group_id' => $group->id,
            'name' => 'Group Beta',
            'display_order' => 2,
            'status' => 'active',
        ];

        $updateResponse = $this->actingAs($this->organizer)->put('/organizer/groups', $updateGroupPayload);
        $updateResponse->assertRedirect("/organizer/tournaments/{$tournament->id}");
        $updateResponse->assertSessionHas('success');

        $this->assertDatabaseHas('groups', [
            'id' => $group->id,
            'name' => 'Group Beta',
            'display_order' => 2,
            'status' => 'active',
        ]);

        // 3. Delete Group
        $deleteResponse = $this->actingAs($this->organizer)->delete('/organizer/groups', ['group_id' => $group->id]);
        $deleteResponse->assertRedirect("/organizer/tournaments/{$tournament->id}");
        $deleteResponse->assertSessionHas('success');

        $this->assertDatabaseMissing('groups', ['id' => $group->id]);
    }

    public function test_organizer_can_auto_generate_groups_for_round(): void
    {
        $payload = [
            'name' => 'Auto Gen Tournament',
            'mode' => 'squad',
            'tournament_type' => 'battle_royale',
            'max_teams' => 32,
            'max_players_per_team' => 4,
            'start_date' => now()->addDays(2)->format('Y-m-d H:i:s'),
            'end_date' => now()->addDays(4)->format('Y-m-d H:i:s'),
            'status' => 'draft',
        ];

        $this->actingAs($this->organizer)->post('/organizer/tournaments', $payload);
        $tournament = Tournament::where('name', 'Auto Gen Tournament')->firstOrFail();

        $this->actingAs($this->organizer)->post('/organizer/stages', [
            'tournament_id' => $tournament->id,
            'name' => 'Qualifiers',
            'stage_type' => 'qualifier',
            'order' => 1,
            'status' => 'pending',
        ]);
        $stage = Stage::where('name', 'Qualifiers')->firstOrFail();

        $this->actingAs($this->organizer)->post('/organizer/rounds', [
            'stage_id' => $stage->id,
            'name' => 'Opening Round',
            'round_number' => 1,
            'number_of_groups' => 3,
            'status' => 'pending',
        ]);
        $round = Round::where('name', 'Opening Round')->firstOrFail();

        // Auto generate groups
        $generateResponse = $this->actingAs($this->organizer)->post('/organizer/groups/generate', [
            'round_id' => $round->id,
            'count' => 3,
        ]);

        $generateResponse->assertRedirect("/organizer/tournaments/{$tournament->id}");
        $generateResponse->assertSessionHas('success');

        $this->assertDatabaseHas('groups', [
            'round_id' => $round->id,
            'name' => 'Group A',
        ]);

        $this->assertDatabaseHas('groups', [
            'round_id' => $round->id,
            'name' => 'Group B',
        ]);

        $this->assertDatabaseHas('groups', [
            'round_id' => $round->id,
            'name' => 'Group C',
        ]);
    }

    public function test_organizer_can_create_update_and_delete_match(): void
    {
        $payload = [
            'name' => 'Match Flow Tournament',
            'mode' => 'squad',
            'tournament_type' => 'battle_royale',
            'max_teams' => 16,
            'max_players_per_team' => 4,
            'start_date' => now()->addDays(2)->format('Y-m-d H:i:s'),
            'end_date' => now()->addDays(4)->format('Y-m-d H:i:s'),
            'status' => 'draft',
        ];

        $this->actingAs($this->organizer)->post('/organizer/tournaments', $payload);
        $tournament = Tournament::where('name', 'Match Flow Tournament')->firstOrFail();

        $this->actingAs($this->organizer)->post('/organizer/stages', [
            'tournament_id' => $tournament->id,
            'name' => 'Stage 1',
            'stage_type' => 'qualifier',
            'order' => 1,
            'status' => 'pending',
        ]);
        $stage = Stage::where('name', 'Stage 1')->firstOrFail();

        $this->actingAs($this->organizer)->post('/organizer/rounds', [
            'stage_id' => $stage->id,
            'name' => 'Round 1',
            'round_number' => 1,
            'number_of_groups' => 1,
            'status' => 'pending',
        ]);
        $round = Round::where('name', 'Round 1')->firstOrFail();

        $this->actingAs($this->organizer)->post('/organizer/groups', [
            'round_id' => $round->id,
            'name' => 'Group A',
            'display_order' => 1,
            'status' => 'pending',
        ]);
        $group = Group::where('name', 'Group A')->firstOrFail();

        // 1. Create Match
        $matchPayload = [
            'group_id' => $group->id,
            'match_number' => 1,
            'name' => 'Match 1 - Erangel',
            'map' => 'Erangel',
            'scheduled_at' => now()->addDays(2)->format('Y-m-d H:i:s'),
            'status' => 'scheduled',
        ];

        $createResponse = $this->actingAs($this->organizer)->post('/organizer/matches', $matchPayload);
        $createResponse->assertRedirect("/organizer/tournaments/{$tournament->id}");
        $createResponse->assertSessionHas('success');

        $this->assertDatabaseHas('matches', [
            'group_id' => $group->id,
            'match_number' => 1,
            'name' => 'Match 1 - Erangel',
            'map' => 'Erangel',
            'status' => 'scheduled',
        ]);

        $match = GameMatch::where('name', 'Match 1 - Erangel')->firstOrFail();

        // 2. Update Match
        $updateMatchPayload = [
            'match_id' => $match->id,
            'match_number' => 1,
            'name' => 'Match 1 - Miramar Battle',
            'map' => 'Miramar',
            'status' => 'live',
        ];

        $updateResponse = $this->actingAs($this->organizer)->put('/organizer/matches', $updateMatchPayload);
        $updateResponse->assertRedirect("/organizer/tournaments/{$tournament->id}");
        $updateResponse->assertSessionHas('success');

        $this->assertDatabaseHas('matches', [
            'id' => $match->id,
            'name' => 'Match 1 - Miramar Battle',
            'map' => 'Miramar',
            'status' => 'live',
        ]);

        // 3. Delete Match
        $deleteResponse = $this->actingAs($this->organizer)->delete('/organizer/matches', ['match_id' => $match->id]);
        $deleteResponse->assertRedirect("/organizer/tournaments/{$tournament->id}");
        $deleteResponse->assertSessionHas('success');

        $this->assertDatabaseMissing('matches', ['id' => $match->id]);
    }

    public function test_organizer_can_register_update_and_delete_squad_teams(): void
    {
        $this->actingAs($this->organizer)->post('/organizer/tournaments', [
            'name' => 'Team Roster Test Cup',
            'mode' => 'squad',
            'tournament_type' => 'battle_royale',
            'max_teams' => 16,
            'max_players_per_team' => 4,
            'start_date' => now()->addDays(2)->format('Y-m-d H:i:s'),
            'end_date' => now()->addDays(4)->format('Y-m-d H:i:s'),
            'rules' => 'Rulebook',
        ]);
        $tournament = Tournament::where('name', 'Team Roster Test Cup')->firstOrFail();

        // 1. Register Squad
        $teamPayload = [
            'tournament_id' => $tournament->id,
            'name' => 'Soul Esports',
            'short_name' => 'SOUL',
            'country' => 'IN',
        ];

        $createResponse = $this->actingAs($this->organizer)->post('/organizer/teams', $teamPayload);
        $createResponse->assertRedirect("/organizer/tournaments/{$tournament->id}");
        $createResponse->assertSessionHas('success');

        $this->assertDatabaseHas('teams', [
            'name' => 'Soul Esports',
            'short_name' => 'SOUL',
            'country' => 'IN',
        ]);

        $team = Team::where('name', 'Soul Esports')->firstOrFail();

        $this->assertDatabaseHas('tournament_team', [
            'tournament_id' => $tournament->id,
            'team_id' => $team->id,
        ]);

        // 2. Update Squad
        $updateResponse = $this->actingAs($this->organizer)->put('/organizer/teams', [
            'team_id' => $team->id,
            'name' => 'Team Soul Updated',
            'short_name' => 'SOUL',
            'country' => 'IN',
        ]);
        $updateResponse->assertRedirect("/organizer/tournaments/{$tournament->id}");
        $updateResponse->assertSessionHas('success');

        $this->assertDatabaseHas('teams', [
            'id' => $team->id,
            'name' => 'Team Soul Updated',
        ]);

        // 3. Delete Squad
        $deleteResponse = $this->actingAs($this->organizer)->delete('/organizer/teams', [
            'team_id' => $team->id,
            'tournament_id' => $tournament->id,
        ]);
        $deleteResponse->assertRedirect("/organizer/tournaments/{$tournament->id}");
        $deleteResponse->assertSessionHas('success');

        $this->assertDatabaseMissing('teams', [
            'id' => $team->id,
        ]);
    }

    public function test_organizer_can_add_update_and_delete_players_with_roles(): void
    {
        $this->actingAs($this->organizer)->post('/organizer/tournaments', [
            'name' => 'Player Roster Championship',
            'mode' => 'squad',
            'tournament_type' => 'battle_royale',
            'max_teams' => 16,
            'max_players_per_team' => 4,
            'start_date' => now()->addDays(2)->format('Y-m-d H:i:s'),
            'end_date' => now()->addDays(4)->format('Y-m-d H:i:s'),
            'rules' => 'Rulebook',
        ]);
        $tournament = Tournament::where('name', 'Player Roster Championship')->firstOrFail();

        // Register Squad first
        $this->actingAs($this->organizer)->post('/organizer/teams', [
            'tournament_id' => $tournament->id,
            'name' => 'GodLike Esports',
            'short_name' => 'GODL',
            'country' => 'IN',
        ]);
        $team = Team::where('name', 'GodLike Esports')->firstOrFail();

        // 1. Add Player with Fragger Role
        $playerPayload = [
            'tournament_id' => $tournament->id,
            'team_id' => $team->id,
            'name' => 'Jonathan',
            'game_uid' => '5123456789',
            'role' => PlayerRole::Fragger->value,
            'country' => 'IN',
        ];

        $createResponse = $this->actingAs($this->organizer)->post('/organizer/players', $playerPayload);
        $createResponse->assertRedirect("/organizer/tournaments/{$tournament->id}");
        $createResponse->assertSessionHas('success');

        $this->assertDatabaseHas('players', [
            'team_id' => $team->id,
            'name' => 'Jonathan',
            'game_uid' => '5123456789',
            'role' => PlayerRole::Fragger->value,
        ]);

        $player = Player::where('name', 'Jonathan')->firstOrFail();

        // 2. Update Player to IGL
        $updateResponse = $this->actingAs($this->organizer)->put('/organizer/players', [
            'player_id' => $player->id,
            'name' => 'Jonathan Gaming',
            'game_uid' => '5123456789',
            'role' => PlayerRole::IGL->value,
            'country' => 'IN',
        ]);
        $updateResponse->assertRedirect("/organizer/tournaments/{$tournament->id}");
        $updateResponse->assertSessionHas('success');

        $this->assertDatabaseHas('players', [
            'id' => $player->id,
            'name' => 'Jonathan Gaming',
            'role' => PlayerRole::IGL->value,
        ]);

        // 3. Delete Player
        $deleteResponse = $this->actingAs($this->organizer)->delete('/organizer/players', [
            'player_id' => $player->id,
            'tournament_id' => $tournament->id,
        ]);
        $deleteResponse->assertRedirect("/organizer/tournaments/{$tournament->id}");
        $deleteResponse->assertSessionHas('success');

        $this->assertDatabaseMissing('players', [
            'id' => $player->id,
        ]);
    }

    public function test_organizer_can_assign_and_remove_team_to_round_group_lobby(): void
    {
        $this->actingAs($this->organizer)->post('/organizer/tournaments', [
            'name' => 'Group Lobby Assignment Cup',
            'mode' => 'squad',
            'tournament_type' => 'battle_royale',
            'max_teams' => 16,
            'max_players_per_team' => 4,
            'start_date' => now()->addDays(2)->format('Y-m-d H:i:s'),
            'end_date' => now()->addDays(4)->format('Y-m-d H:i:s'),
            'rules' => 'Rulebook',
        ]);
        $tournament = Tournament::where('name', 'Group Lobby Assignment Cup')->firstOrFail();

        // Stage, Round, Group
        $this->actingAs($this->organizer)->post('/organizer/stages', [
            'tournament_id' => $tournament->id,
            'name' => 'Stage 1',
            'stage_type' => 'qualifier',
            'order' => 1,
            'status' => 'pending',
        ]);
        $stage = Stage::where('name', 'Stage 1')->firstOrFail();

        $this->actingAs($this->organizer)->post('/organizer/rounds', [
            'stage_id' => $stage->id,
            'name' => 'Round 1',
            'round_number' => 1,
            'number_of_groups' => 1,
            'status' => 'pending',
        ]);
        $round = Round::where('name', 'Round 1')->firstOrFail();

        $this->actingAs($this->organizer)->post('/organizer/groups', [
            'round_id' => $round->id,
            'name' => 'Lobby Alpha',
            'display_order' => 1,
            'status' => 'pending',
        ]);
        $group = Group::where('name', 'Lobby Alpha')->firstOrFail();

        // Register Squad
        $this->actingAs($this->organizer)->post('/organizer/teams', [
            'tournament_id' => $tournament->id,
            'name' => 'Team Secret',
            'short_name' => 'TS',
            'country' => 'MY',
        ]);
        $team = Team::where('name', 'Team Secret')->firstOrFail();

        // 1. Assign Squad to Group
        $assignResponse = $this->actingAs($this->organizer)->post('/organizer/groups/assign-team', [
            'group_id' => $group->id,
            'team_id' => $team->id,
            'seed' => 1,
        ]);
        $assignResponse->assertRedirect("/organizer/tournaments/{$tournament->id}");
        $assignResponse->assertSessionHas('success');

        $this->assertDatabaseHas('group_team', [
            'group_id' => $group->id,
            'team_id' => $team->id,
            'seed' => 1,
        ]);

        // 2. Remove Squad from Group
        $removeResponse = $this->actingAs($this->organizer)->post('/organizer/groups/remove-team', [
            'group_id' => $group->id,
            'team_id' => $team->id,
        ]);
        $removeResponse->assertRedirect("/organizer/tournaments/{$tournament->id}");
        $removeResponse->assertSessionHas('success');

        $this->assertDatabaseMissing('group_team', [
            'group_id' => $group->id,
            'team_id' => $team->id,
        ]);
    }
}
