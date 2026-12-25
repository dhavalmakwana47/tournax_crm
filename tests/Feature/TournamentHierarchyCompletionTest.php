<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\DTOs\UpdateTournamentDTO;
use App\Enums\GroupStatus;
use App\Enums\MatchStatus;
use App\Enums\RoundStatus;
use App\Enums\StageStatus;
use App\Enums\StageType;
use App\Enums\TournamentStatus;
use App\Exceptions\IncompleteChildrenException;
use App\Models\Game;
use App\Models\GameMatch;
use App\Models\Group;
use App\Models\Round;
use App\Models\Stage;
use App\Models\Tournament;
use App\Models\User;
use App\Repositories\Contracts\GroupRepositoryInterface;
use App\Repositories\Contracts\RoundRepositoryInterface;
use App\Repositories\Contracts\StageRepositoryInterface;
use App\Services\Tournament\TournamentCompletionGuardService;
use App\Services\TournamentService;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Tests\TestCase;

class TournamentHierarchyCompletionTest extends TestCase
{
    use DatabaseTransactions;

    public function test_group_completion_is_blocked_until_matches_are_completed_or_cancelled(): void
    {
        $tree = $this->createTournamentTree();
        $guard = app(TournamentCompletionGuardService::class);

        try {
            $guard->assertCanCompleteGroup($tree['groupA1'], GroupStatus::Completed->value);
            $this->fail('Expected IncompleteChildrenException for groupA1.');
        } catch (IncompleteChildrenException $e) {
            $this->assertSame('group', $e->parentType);
            $this->assertSame('match', $e->childType);
            $this->assertSame(3, $e->incompleteCount); // A1 Scheduled, A1 Live, Shared A1/B1 (Cancelled excluded)
            $this->assertStringContainsString('A1 Scheduled', $e->getMessage());
            $this->assertStringNotContainsString('A1 Cancelled', $e->getMessage());
            $this->assertSame(GroupStatus::Active, $tree['groupA1']->fresh()->status);
        }

        // Complete the remaining non-cancelled matches in groupA1 (including shared match).
        $tree['matchA1Scheduled']->update(['status' => MatchStatus::Completed->value]);
        $tree['matchA1Live']->update(['status' => MatchStatus::Completed->value]);
        $tree['sharedMatch']->update(['status' => MatchStatus::Completed->value]);

        // Cancelled match must not block completion.
        $guard->assertCanCompleteGroup($tree['groupA1'], GroupStatus::Completed->value);
        app(GroupRepositoryInterface::class)->update($tree['groupA1'], ['status' => GroupStatus::Completed->value]);
        $this->assertSame(GroupStatus::Completed, $tree['groupA1']->fresh()->status);
    }

    public function test_shared_match_blocks_both_linked_groups_while_incomplete(): void
    {
        $tree = $this->createTournamentTree();
        $guard = app(TournamentCompletionGuardService::class);

        $tree['matchB1']->update(['status' => MatchStatus::Completed->value]);

        try {
            $guard->assertCanCompleteGroup($tree['groupB1'], GroupStatus::Completed->value);
            $this->fail('Expected sharedMatch to block groupB1.');
        } catch (IncompleteChildrenException $e) {
            $this->assertSame(1, $e->incompleteCount);
            $this->assertStringContainsString('Shared A1/B1', $e->getMessage());
        }

        $tree['sharedMatch']->update(['status' => MatchStatus::Cancelled->value]);
        $guard->assertCanCompleteGroup($tree['groupB1'], GroupStatus::Completed->value);
        $this->addToAssertionCount(1);
    }

    public function test_round_completion_is_blocked_until_all_groups_are_completed(): void
    {
        $tree = $this->createTournamentTree();
        $guard = app(TournamentCompletionGuardService::class);

        try {
            $guard->assertCanCompleteRound($tree['roundA1'], RoundStatus::Completed->value);
            $this->fail('Expected IncompleteChildrenException for roundA1.');
        } catch (IncompleteChildrenException $e) {
            $this->assertSame('round', $e->parentType);
            $this->assertSame('group', $e->childType);
            $this->assertSame(1, $e->incompleteCount);
            $this->assertStringContainsString('Group A1', $e->getMessage());
        }

        $tree['groupA1']->update(['status' => GroupStatus::Completed->value]);
        $guard->assertCanCompleteRound($tree['roundA1'], RoundStatus::Completed->value);
        app(RoundRepositoryInterface::class)->update($tree['roundA1'], ['status' => RoundStatus::Completed->value]);
        $this->assertSame(RoundStatus::Completed, $tree['roundA1']->fresh()->status);
    }

    public function test_stage_completion_is_blocked_until_all_rounds_are_completed(): void
    {
        $tree = $this->createTournamentTree();
        $guard = app(TournamentCompletionGuardService::class);

        try {
            $guard->assertCanCompleteStage($tree['stageA'], StageStatus::Completed->value);
            $this->fail('Expected IncompleteChildrenException for stageA.');
        } catch (IncompleteChildrenException $e) {
            $this->assertSame('stage', $e->parentType);
            $this->assertSame('round', $e->childType);
            $this->assertSame(1, $e->incompleteCount);
            $this->assertStringContainsString('Round A1', $e->getMessage());
        }

        $tree['roundA1']->update(['status' => RoundStatus::Completed->value]);
        $guard->assertCanCompleteStage($tree['stageA'], StageStatus::Completed->value);
        app(StageRepositoryInterface::class)->update($tree['stageA'], ['status' => StageStatus::Completed->value]);
        $this->assertSame(StageStatus::Completed, $tree['stageA']->fresh()->status);
    }

    public function test_tournament_service_blocks_completion_until_all_stages_are_completed(): void
    {
        $tree = $this->createTournamentTree();
        $service = app(TournamentService::class);

        try {
            $service->updateStatus($tree['tournament'], TournamentStatus::Completed);
            $this->fail('Expected IncompleteChildrenException for tournament.');
        } catch (IncompleteChildrenException $e) {
            $this->assertSame('tournament', $e->parentType);
            $this->assertSame('stage', $e->childType);
            $this->assertSame(2, $e->incompleteCount);
            $this->assertStringContainsString('Stage A', $e->getMessage());
            $this->assertStringContainsString('Stage B', $e->getMessage());
            $this->assertSame(TournamentStatus::Live, $tree['tournament']->fresh()->status);
        }

        // Complete only Stage A — should still block on Stage B.
        $tree['stageA']->update(['status' => StageStatus::Completed->value]);

        try {
            $service->update(
                $tree['tournament'],
                UpdateTournamentDTO::fromArray(['status' => TournamentStatus::Completed->value]),
            );
            $this->fail('Expected IncompleteChildrenException for remaining Stage B.');
        } catch (IncompleteChildrenException $e) {
            $this->assertSame(1, $e->incompleteCount);
            $this->assertStringContainsString('Stage B', $e->getMessage());
            $this->assertSame(TournamentStatus::Live, $tree['tournament']->fresh()->status);
        }

        // Once all stages are completed, tournament can be completed.
        $tree['stageB']->update(['status' => StageStatus::Completed->value]);
        $updated = $service->updateStatus($tree['tournament'], TournamentStatus::Completed);

        $this->assertSame(TournamentStatus::Completed, $updated->status);
    }

    public function test_empty_parents_and_non_completed_transitions_are_allowed(): void
    {
        $user = User::query()->first() ?? User::factory()->create();
        $game = Game::query()->first() ?? Game::query()->create(['name' => 'BGMI Test', 'slug' => 'bgmi-test-'.uniqid()]);
        $guard = app(TournamentCompletionGuardService::class);

        $emptyTournament = Tournament::query()->create([
            'created_by'           => $user->id,
            'game_id'              => $game->id,
            'name'                 => 'Empty Cup '.uniqid(),
            'slug'                 => 'empty-cup-'.uniqid(),
            'mode'                 => 'squad',
            'tournament_type'      => 'battle_royale',
            'status'               => TournamentStatus::Draft->value,
            'max_teams'            => 16,
            'max_players_per_team' => 4,
            'start_date'           => now()->toDateTimeString(),
            'end_date'             => now()->addDay()->toDateTimeString(),
        ]);

        $guard->assertCanCompleteTournament($emptyTournament, TournamentStatus::Completed);

        $tree = $this->createTournamentTree();
        $guard->assertCanCompleteTournament($tree['tournament'], TournamentStatus::Published);
        $guard->assertCanCompleteStage($tree['stageA'], StageStatus::Active);
        $guard->assertCanCompleteRound($tree['roundA1'], RoundStatus::Active);
        $guard->assertCanCompleteGroup($tree['groupA1'], GroupStatus::Active);
        $this->addToAssertionCount(5);
    }

    /**
     * @return array<string, mixed>
     */
    private function createTournamentTree(): array
    {
        $user = User::query()->first() ?? User::factory()->create();
        $game = Game::query()->first() ?? Game::query()->create(['name' => 'BGMI Test', 'slug' => 'bgmi-test-'.uniqid()]);

        $tournament = Tournament::query()->create([
            'created_by'           => $user->id,
            'game_id'              => $game->id,
            'name'                 => 'Guard Test Cup '.uniqid(),
            'slug'                 => 'guard-test-cup-'.uniqid(),
            'mode'                 => 'squad',
            'tournament_type'      => 'battle_royale',
            'status'               => TournamentStatus::Live->value,
            'max_teams'            => 16,
            'max_players_per_team' => 4,
            'start_date'           => now()->toDateTimeString(),
            'end_date'             => now()->addDays(2)->toDateTimeString(),
        ]);

        $stageA = Stage::query()->create([
            'tournament_id' => $tournament->id,
            'name'          => 'Stage A',
            'stage_type'    => StageType::Qualifier->value,
            'order'         => 1,
            'status'        => StageStatus::Active->value,
        ]);
        $stageB = Stage::query()->create([
            'tournament_id' => $tournament->id,
            'name'          => 'Stage B',
            'stage_type'    => StageType::Qualifier->value,
            'order'         => 2,
            'status'        => StageStatus::Active->value,
        ]);

        $roundA1 = Round::query()->create([
            'stage_id'         => $stageA->id,
            'name'             => 'Round A1',
            'round_number'     => 1,
            'number_of_groups' => 1,
            'status'           => RoundStatus::Active->value,
        ]);
        $roundB1 = Round::query()->create([
            'stage_id'         => $stageB->id,
            'name'             => 'Round B1',
            'round_number'     => 1,
            'number_of_groups' => 1,
            'status'           => RoundStatus::Active->value,
        ]);

        $groupA1 = Group::query()->create([
            'round_id'      => $roundA1->id,
            'name'          => 'Group A1',
            'display_order' => 1,
            'status'        => GroupStatus::Active->value,
        ]);
        $groupB1 = Group::query()->create([
            'round_id'      => $roundB1->id,
            'name'          => 'Group B1',
            'display_order' => 1,
            'status'        => GroupStatus::Active->value,
        ]);

        $matchA1Scheduled = GameMatch::query()->create([
            'group_id'     => $groupA1->id,
            'match_number' => 1,
            'name'         => 'A1 Scheduled',
            'status'       => MatchStatus::Scheduled->value,
        ]);
        $matchA1Scheduled->syncLinkedGroups([$groupA1->id], $groupA1->id);

        $matchA1Live = GameMatch::query()->create([
            'group_id'     => $groupA1->id,
            'match_number' => 2,
            'name'         => 'A1 Live',
            'status'       => MatchStatus::Live->value,
        ]);
        $matchA1Live->syncLinkedGroups([$groupA1->id], $groupA1->id);

        $matchA1Cancelled = GameMatch::query()->create([
            'group_id'     => $groupA1->id,
            'match_number' => 3,
            'name'         => 'A1 Cancelled',
            'status'       => MatchStatus::Cancelled->value,
        ]);
        $matchA1Cancelled->syncLinkedGroups([$groupA1->id], $groupA1->id);

        $matchB1 = GameMatch::query()->create([
            'group_id'     => $groupB1->id,
            'match_number' => 1,
            'name'         => 'B1 Scheduled',
            'status'       => MatchStatus::Scheduled->value,
        ]);
        $matchB1->syncLinkedGroups([$groupB1->id], $groupB1->id);

        $sharedMatch = GameMatch::query()->create([
            'group_id'     => $groupA1->id,
            'match_number' => 4,
            'name'         => 'Shared A1/B1',
            'status'       => MatchStatus::Scheduled->value,
        ]);
        $sharedMatch->syncLinkedGroups([$groupA1->id, $groupB1->id], $groupA1->id);

        return compact(
            'tournament',
            'stageA',
            'stageB',
            'roundA1',
            'roundB1',
            'groupA1',
            'groupB1',
            'matchA1Scheduled',
            'matchA1Live',
            'matchA1Cancelled',
            'matchB1',
            'sharedMatch',
        );
    }
}
