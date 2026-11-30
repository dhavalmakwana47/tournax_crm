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
            ->has('leaderboards.tournament')
            ->has('leaderboards.stages')
            ->has('leaderboards.rounds')
            ->has('leaderboards.groups')
            ->has('leaderboards.matches')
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

    public function test_organizer_can_quick_update_tournament_status(): void
    {
        $this->actingAs($this->organizer)->post('/organizer/tournaments', [
            'name' => 'Quick Status Cup',
            'mode' => 'squad',
            'tournament_type' => 'battle_royale',
            'max_teams' => 16,
            'max_players_per_team' => 4,
            'start_date' => now()->addDays(2)->format('Y-m-d H:i:s'),
            'end_date' => now()->addDays(4)->format('Y-m-d H:i:s'),
            'status' => 'draft',
        ]);
        $tournament = Tournament::where('name', 'Quick Status Cup')->firstOrFail();

        $response = $this->actingAs($this->organizer)
            ->patch("/organizer/tournaments/{$tournament->id}/status", ['status' => 'live']);

        $response->assertRedirect("/organizer/tournaments/{$tournament->id}");
        $this->assertDatabaseHas('tournaments', [
            'id' => $tournament->id,
            'status' => 'live',
        ]);
    }

    public function test_organizer_can_bulk_assign_and_auto_distribute_squads(): void
    {
        $this->actingAs($this->organizer)->post('/organizer/tournaments', [
            'name' => 'Seeding Board Cup',
            'mode' => 'squad',
            'tournament_type' => 'battle_royale',
            'max_teams' => 16,
            'max_players_per_team' => 4,
            'start_date' => now()->addDays(2)->format('Y-m-d H:i:s'),
            'end_date' => now()->addDays(4)->format('Y-m-d H:i:s'),
            'status' => 'draft',
        ]);
        $tournament = Tournament::where('name', 'Seeding Board Cup')->firstOrFail();

        $this->actingAs($this->organizer)->post('/organizer/stages', [
            'tournament_id' => $tournament->id,
            'name' => 'Qualifiers',
            'stage_type' => 'qualifier',
            'order' => 1,
        ]);
        $stage = Stage::where('tournament_id', $tournament->id)->firstOrFail();

        $this->actingAs($this->organizer)->post('/organizer/rounds', [
            'stage_id' => $stage->id,
            'name' => 'Round 1',
            'round_number' => 1,
            'number_of_groups' => 2,
        ]);
        $round = Round::where('stage_id', $stage->id)->firstOrFail();

        $this->actingAs($this->organizer)->post('/organizer/groups/generate', [
            'round_id' => $round->id,
            'count' => 2,
        ]);
        $groups = Group::where('round_id', $round->id)->orderBy('display_order')->get();

        foreach (['Alpha', 'Bravo', 'Charlie', 'Delta'] as $idx => $name) {
            $this->actingAs($this->organizer)->post('/organizer/teams', [
                'tournament_id' => $tournament->id,
                'name' => "Team {$name}",
                'short_name' => "T{$idx}",
                'country' => 'US',
            ]);
        }
        $teams = Team::orderBy('id')->get();

        // Bulk assign first 2 teams to Group A
        $bulkResponse = $this->actingAs($this->organizer)->post('/organizer/groups/bulk-assign', [
            'group_id' => $groups[0]->id,
            'team_ids' => [$teams[0]->id, $teams[1]->id],
        ]);
        $bulkResponse->assertRedirect("/organizer/tournaments/{$tournament->id}");
        $this->assertDatabaseCount('group_team', 2);

        // Auto-distribute remaining 2 teams across round (should balance into Group B)
        $autoResponse = $this->actingAs($this->organizer)->post('/organizer/groups/auto-distribute', [
            'round_id' => $round->id,
            'shuffle' => false,
        ]);
        $autoResponse->assertRedirect("/organizer/tournaments/{$tournament->id}");
        $this->assertDatabaseCount('group_team', 4);
    }

    public function test_organizer_can_bulk_generate_matches_for_round(): void
    {
        $this->actingAs($this->organizer)->post('/organizer/tournaments', [
            'name' => 'Bulk Match Cup',
            'mode' => 'squad',
            'tournament_type' => 'battle_royale',
            'max_teams' => 16,
            'max_players_per_team' => 4,
            'start_date' => now()->addDays(2)->format('Y-m-d H:i:s'),
            'end_date' => now()->addDays(4)->format('Y-m-d H:i:s'),
            'status' => 'draft',
        ]);
        $tournament = Tournament::where('name', 'Bulk Match Cup')->firstOrFail();

        $this->actingAs($this->organizer)->post('/organizer/stages', [
            'tournament_id' => $tournament->id,
            'name' => 'Finals',
            'stage_type' => 'grand_final',
            'order' => 1,
        ]);
        $stage = Stage::where('tournament_id', $tournament->id)->firstOrFail();

        $this->actingAs($this->organizer)->post('/organizer/rounds', [
            'stage_id' => $stage->id,
            'name' => 'Final Round',
            'round_number' => 1,
            'number_of_groups' => 2,
        ]);
        $round = Round::where('stage_id', $stage->id)->firstOrFail();

        $this->actingAs($this->organizer)->post('/organizer/groups/generate', [
            'round_id' => $round->id,
            'count' => 2,
        ]);

        $response = $this->actingAs($this->organizer)->post('/organizer/matches/generate', [
            'round_id' => $round->id,
            'count' => 3,
            'maps' => ['Erangel', 'Miramar', 'Sanhok'],
            'start_at' => now()->addDays(3)->format('Y-m-d H:i:s'),
            'interval_minutes' => 45,
        ]);

        $response->assertRedirect("/organizer/tournaments/{$tournament->id}");
        $this->assertDatabaseCount('matches', 6);
    }

    public function test_organizer_can_create_update_and_delete_point_system_for_round_or_group(): void
    {
        $this->actingAs($this->organizer)->post('/organizer/tournaments', [
            'name' => 'Points Cup',
            'mode' => 'squad',
            'tournament_type' => 'battle_royale',
            'max_teams' => 16,
            'max_players_per_team' => 4,
            'start_date' => now()->addDays(2)->format('Y-m-d H:i:s'),
            'end_date' => now()->addDays(4)->format('Y-m-d H:i:s'),
            'status' => 'draft',
        ]);
        $tournament = Tournament::where('name', 'Points Cup')->firstOrFail();

        $this->actingAs($this->organizer)->post('/organizer/stages', [
            'tournament_id' => $tournament->id,
            'name' => 'Qualifiers',
            'stage_type' => 'qualifier',
            'order' => 1,
        ]);
        $stage = Stage::where('tournament_id', $tournament->id)->firstOrFail();

        $this->actingAs($this->organizer)->post('/organizer/rounds', [
            'stage_id' => $stage->id,
            'name' => 'Round 1',
            'round_number' => 1,
            'number_of_groups' => 2,
        ]);
        $round = Round::where('stage_id', $stage->id)->firstOrFail();

        $this->actingAs($this->organizer)->post('/organizer/groups/generate', [
            'round_id' => $round->id,
            'count' => 2,
        ]);

        // Apply to entire round (2 groups)
        $storeResponse = $this->actingAs($this->organizer)->post('/organizer/point-systems', [
            'round_id' => $round->id,
            'name' => 'BGMI 10-Point System',
            'kill_point' => 1,
            'rules' => [
                ['placement' => 1, 'placement_points' => 10],
                ['placement' => 2, 'placement_points' => 6],
            ],
        ]);
        $storeResponse->assertRedirect("/organizer/tournaments/{$tournament->id}");
        $this->assertDatabaseCount('point_systems', 2);
        $this->assertDatabaseCount('point_system_rules', 4);

        $ps = \App\Models\PointSystem::firstOrFail();

        // Update point system
        $updateResponse = $this->actingAs($this->organizer)->put('/organizer/point-systems', [
            'point_system_id' => $ps->id,
            'name' => 'Updated 15-Point System',
            'kill_point' => 1.5,
            'status' => false,
            'rules' => [
                ['placement' => 1, 'placement_points' => 15],
            ],
        ]);
        $updateResponse->assertRedirect("/organizer/tournaments/{$tournament->id}");
        $this->assertDatabaseHas('point_systems', [
            'id' => $ps->id,
            'name' => 'Updated 15-Point System',
            'status' => false,
        ]);

        // Delete point system is blocked because point systems are required for matches
        $deleteResponse = $this->actingAs($this->organizer)->delete('/organizer/point-systems', [
            'point_system_id' => $ps->id,
        ]);
        $deleteResponse->assertSessionHas('error');
        $this->assertDatabaseHas('point_systems', ['id' => $ps->id]);
    }

    public function test_default_point_system_is_auto_created_when_match_is_scheduled(): void
    {
        $this->actingAs($this->organizer)->post('/organizer/tournaments', [
            'name' => 'Auto Points Cup',
            'mode' => 'squad',
            'tournament_type' => 'battle_royale',
            'max_teams' => 16,
            'max_players_per_team' => 4,
            'start_date' => now()->addDays(2)->format('Y-m-d H:i:s'),
            'end_date' => now()->addDays(4)->format('Y-m-d H:i:s'),
            'status' => 'draft',
        ]);
        $tournament = Tournament::where('name', 'Auto Points Cup')->firstOrFail();

        $this->actingAs($this->organizer)->post('/organizer/stages', [
            'tournament_id' => $tournament->id,
            'name' => 'Qualifiers',
            'stage_type' => 'qualifier',
            'order' => 1,
        ]);
        $stage = Stage::where('tournament_id', $tournament->id)->firstOrFail();

        $this->actingAs($this->organizer)->post('/organizer/rounds', [
            'stage_id' => $stage->id,
            'name' => 'Round 1',
            'round_number' => 1,
            'number_of_groups' => 1,
        ]);
        $round = Round::where('stage_id', $stage->id)->firstOrFail();

        $this->actingAs($this->organizer)->post('/organizer/groups', [
            'round_id' => $round->id,
            'name' => 'Group A',
            'display_order' => 1,
        ]);
        $group = Group::where('round_id', $round->id)->firstOrFail();

        // Point system is already auto-created on group creation
        $this->assertDatabaseHas('point_systems', [
            'group_id' => $group->id,
            'status' => true,
        ]);

        $this->actingAs($this->organizer)->post('/organizer/matches', [
            'group_id' => $group->id,
            'match_number' => 1,
            'name' => 'Match 1',
            'map' => 'Erangel',
        ]);

        $this->assertDatabaseCount('point_systems', 1);
        $this->assertDatabaseCount('point_system_rules', 8);
    }

    public function test_organizer_can_import_assign_update_slots_and_remove_teams_in_match(): void
    {
        $this->actingAs($this->organizer)->post('/organizer/tournaments', [
            'name' => 'Match Lineup Cup',
            'mode' => 'squad',
            'tournament_type' => 'battle_royale',
            'max_teams' => 16,
            'max_players_per_team' => 4,
            'start_date' => now()->addDays(2)->format('Y-m-d H:i:s'),
            'end_date' => now()->addDays(4)->format('Y-m-d H:i:s'),
            'status' => 'draft',
        ]);
        $tournament = Tournament::where('name', 'Match Lineup Cup')->firstOrFail();

        $this->actingAs($this->organizer)->post('/organizer/stages', [
            'tournament_id' => $tournament->id,
            'name' => 'Qualifiers',
            'stage_type' => 'qualifier',
            'order' => 1,
        ]);
        $stage = Stage::where('tournament_id', $tournament->id)->firstOrFail();

        $this->actingAs($this->organizer)->post('/organizer/rounds', [
            'stage_id' => $stage->id,
            'name' => 'Round 1',
            'round_number' => 1,
            'number_of_groups' => 1,
        ]);
        $round = Round::where('stage_id', $stage->id)->firstOrFail();

        $this->actingAs($this->organizer)->post('/organizer/groups', [
            'round_id' => $round->id,
            'name' => 'Group A',
            'display_order' => 1,
        ]);
        $group = Group::where('round_id', $round->id)->firstOrFail();

        foreach (['Team One', 'Team Two', 'Team Three'] as $idx => $name) {
            $this->actingAs($this->organizer)->post('/organizer/teams', [
                'tournament_id' => $tournament->id,
                'name' => $name,
                'short_name' => 'T'.($idx + 1),
                'country' => 'US',
            ]);
        }
        $teams = Team::orderBy('id')->get();

        // Assign first 2 teams to Group A
        $this->actingAs($this->organizer)->post('/organizer/groups/bulk-assign', [
            'group_id' => $group->id,
            'team_ids' => [$teams[0]->id, $teams[1]->id],
        ]);

        // Create Match 1
        $this->actingAs($this->organizer)->post('/organizer/matches', [
            'group_id' => $group->id,
            'match_number' => 1,
            'name' => 'Match 1',
            'map' => 'Erangel',
        ]);
        $match = GameMatch::where('group_id', $group->id)->firstOrFail();

        // 1. Import all lobby teams into match
        $importResponse = $this->actingAs($this->organizer)->post('/organizer/matches/import-group-teams', [
            'match_id' => $match->id,
        ]);
        $importResponse->assertRedirect("/organizer/tournaments/{$tournament->id}");
        $this->assertDatabaseCount('match_team', 2);

        // 2. Update slots & lanes in bulk
        $slotsResponse = $this->actingAs($this->organizer)->post('/organizer/matches/update-slots', [
            'match_id' => $match->id,
            'slots' => [
                ['team_id' => $teams[0]->id, 'slot' => 5, 'lane' => 'Drop A', 'status' => 'confirmed'],
                ['team_id' => $teams[1]->id, 'slot' => 2, 'lane' => 'Drop B', 'status' => 'no_show'],
            ],
        ]);
        $slotsResponse->assertRedirect("/organizer/tournaments/{$tournament->id}");
        $this->assertDatabaseHas('match_team', [
            'match_id' => $match->id,
            'team_id' => $teams[0]->id,
            'slot' => 5,
            'lane' => 'Drop A',
        ]);

        // 3. Remove 1 team and re-add manually
        $removeResponse = $this->actingAs($this->organizer)->post('/organizer/matches/remove-team', [
            'match_id' => $match->id,
            'team_id' => $teams[1]->id,
        ]);
        $removeResponse->assertRedirect("/organizer/tournaments/{$tournament->id}");

        $addResponse = $this->actingAs($this->organizer)->post('/organizer/matches/add-team', [
            'match_id' => $match->id,
            'team_id' => $teams[1]->id,
            'slot' => 1,
            'lane' => 'North',
        ]);
        $addResponse->assertRedirect("/organizer/tournaments/{$tournament->id}");
        $this->assertDatabaseHas('match_team', [
            'match_id' => $match->id,
            'team_id' => $teams[1]->id,
            'slot' => 1,
            'lane' => 'North',
        ]);
    }

    public function test_organizer_can_submit_and_reset_match_results_on_web(): void
    {
        $this->actingAs($this->organizer)->post('/organizer/tournaments', [
            'name' => 'Results Cup',
            'mode' => 'squad',
            'tournament_type' => 'battle_royale',
            'max_teams' => 16,
            'max_players_per_team' => 4,
            'start_date' => now()->addDays(2)->format('Y-m-d H:i:s'),
            'end_date' => now()->addDays(4)->format('Y-m-d H:i:s'),
            'status' => 'draft',
        ]);
        $tournament = Tournament::where('name', 'Results Cup')->firstOrFail();

        $this->actingAs($this->organizer)->post('/organizer/stages', [
            'tournament_id' => $tournament->id,
            'name' => 'Finals',
            'stage_type' => 'grand_final',
            'order' => 1,
        ]);
        $stage = Stage::where('tournament_id', $tournament->id)->firstOrFail();

        $this->actingAs($this->organizer)->post('/organizer/rounds', [
            'stage_id' => $stage->id,
            'name' => 'Final Round',
            'round_number' => 1,
            'number_of_groups' => 1,
        ]);
        $round = Round::where('stage_id', $stage->id)->firstOrFail();

        $this->actingAs($this->organizer)->post('/organizer/groups', [
            'round_id' => $round->id,
            'name' => 'Lobby A',
            'display_order' => 1,
        ]);
        $group = Group::where('round_id', $round->id)->firstOrFail();

        $this->actingAs($this->organizer)->post('/organizer/teams', [
            'tournament_id' => $tournament->id,
            'name' => 'Team Apex',
            'short_name' => 'APX',
            'country' => 'US',
        ]);
        $team = Team::where('name', 'Team Apex')->firstOrFail();

        $this->actingAs($this->organizer)->post('/organizer/players', [
            'tournament_id' => $tournament->id,
            'team_id' => $team->id,
            'name' => 'ApexOne',
            'game_uid' => '1001',
            'role' => 'igl',
            'country' => 'US',
        ]);
        $player = Player::where('team_id', $team->id)->firstOrFail();

        $this->actingAs($this->organizer)->post('/organizer/groups/assign-team', [
            'group_id' => $group->id,
            'team_id' => $team->id,
            'seed' => 1,
        ]);

        $this->actingAs($this->organizer)->post('/organizer/matches', [
            'group_id' => $group->id,
            'match_number' => 1,
            'name' => 'Match 1',
            'map' => 'Erangel',
        ]);
        $match = GameMatch::where('group_id', $group->id)->firstOrFail();

        // 1. Submit match results (Standard 10-pt default: #1 = 10 + 4 kills = 14 pts)
        $submitResponse = $this->actingAs($this->organizer)->post('/organizer/matches/results', [
            'match_id' => $match->id,
            'results' => [
                [
                    'team_id' => $team->id,
                    'rank' => 1,
                    'kills' => 4,
                    'bonus_points' => 0,
                    'penalty_points' => 0,
                    'players' => [
                        [
                            'player_id' => $player->id,
                            'kills' => 4,
                            'assists' => 1,
                            'damage' => 620,
                            'headshots' => 2,
                        ],
                    ],
                ],
            ],
        ]);
        $submitResponse->assertRedirect("/organizer/tournaments/{$tournament->id}");
        $this->assertDatabaseHas('match_results', [
            'match_id' => $match->id,
            'team_id' => $team->id,
            'rank' => 1,
            'placement_points' => 10,
            'kill_points' => 4,
            'total_points' => 14,
        ]);
        $this->assertDatabaseHas('matches', [
            'id' => $match->id,
            'status' => 'completed',
        ]);

        // Verify all 5 leaderboard scopes populate on the workspace show page
        $showResponse = $this->actingAs($this->organizer)->get("/organizer/tournaments/{$tournament->id}");
        $showResponse->assertInertia(fn ($page) => $page
            ->where('leaderboards.tournament.0.points', 14)
            ->where("leaderboards.stages.{$stage->id}.0.points", 14)
            ->where("leaderboards.rounds.{$round->id}.0.points", 14)
            ->where("leaderboards.groups.{$group->id}.0.points", 14)
            ->where("leaderboards.matches.{$match->id}.0.points", 14)
        );

        // 2. Reset match results
        $deleteResponse = $this->actingAs($this->organizer)->delete('/organizer/matches/results', [
            'match_id' => $match->id,
        ]);
        $deleteResponse->assertRedirect("/organizer/tournaments/{$tournament->id}");
        $this->assertDatabaseMissing('match_results', ['match_id' => $match->id]);
        $this->assertDatabaseHas('matches', [
            'id' => $match->id,
            'status' => 'scheduled',
        ]);
    }
}
