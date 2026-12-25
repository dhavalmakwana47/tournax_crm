<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Enums\GroupStatus;
use App\Enums\MatchStatus;
use App\Enums\RoundStatus;
use App\Enums\StageStatus;
use App\Enums\StageType;
use App\Enums\TournamentStatus;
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
use App\Repositories\Contracts\TournamentRepositoryInterface;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Tests\TestCase;

class TournamentHierarchyCompletionTest extends TestCase
{
    use DatabaseTransactions;

    public function test_completing_tournament_cascades_to_stages_rounds_groups_and_matches(): void
    {
        $tree = $this->createTournamentTree();

        app(TournamentRepositoryInterface::class)->updateStatus(
            $tree['tournament'],
            TournamentStatus::Completed,
        );

        $this->assertSame(TournamentStatus::Completed, $tree['tournament']->fresh()->status);
        $this->assertSame(StageStatus::Completed, $tree['stageA']->fresh()->status);
        $this->assertSame(StageStatus::Completed, $tree['stageB']->fresh()->status);
        $this->assertSame(RoundStatus::Completed, $tree['roundA1']->fresh()->status);
        $this->assertSame(RoundStatus::Completed, $tree['roundB1']->fresh()->status);
        $this->assertSame(GroupStatus::Completed, $tree['groupA1']->fresh()->status);
        $this->assertSame(GroupStatus::Completed, $tree['groupB1']->fresh()->status);
        $this->assertSame(MatchStatus::Completed, $tree['matchA1Scheduled']->fresh()->status);
        $this->assertNotNull($tree['matchA1Scheduled']->fresh()->ended_at);
        $this->assertSame(MatchStatus::Completed, $tree['matchA1Live']->fresh()->status);
        $this->assertSame(MatchStatus::Cancelled, $tree['matchA1Cancelled']->fresh()->status);
        $this->assertSame(MatchStatus::Completed, $tree['matchB1']->fresh()->status);
        $this->assertSame(MatchStatus::Completed, $tree['sharedMatch']->fresh()->status);
    }

    public function test_completing_stage_only_cascades_within_that_stage(): void
    {
        $tree = $this->createTournamentTree();

        app(StageRepositoryInterface::class)->update($tree['stageA'], [
            'status' => StageStatus::Completed->value,
        ]);

        $this->assertSame(StageStatus::Completed, $tree['stageA']->fresh()->status);
        $this->assertSame(RoundStatus::Completed, $tree['roundA1']->fresh()->status);
        $this->assertSame(GroupStatus::Completed, $tree['groupA1']->fresh()->status);
        $this->assertSame(MatchStatus::Completed, $tree['matchA1Scheduled']->fresh()->status);
        $this->assertSame(MatchStatus::Cancelled, $tree['matchA1Cancelled']->fresh()->status);

        // Sibling stage remains untouched.
        $this->assertSame(StageStatus::Active, $tree['stageB']->fresh()->status);
        $this->assertSame(RoundStatus::Active, $tree['roundB1']->fresh()->status);
        $this->assertSame(GroupStatus::Active, $tree['groupB1']->fresh()->status);
        $this->assertSame(MatchStatus::Scheduled, $tree['matchB1']->fresh()->status);
        // Shared match with incomplete groupB1 stays scheduled until groupB1 completes.
        $this->assertSame(MatchStatus::Scheduled, $tree['sharedMatch']->fresh()->status);
    }

    public function test_completing_round_cascades_to_groups_and_matches(): void
    {
        $tree = $this->createTournamentTree();

        app(RoundRepositoryInterface::class)->update($tree['roundA1'], [
            'status' => RoundStatus::Completed->value,
        ]);

        $this->assertSame(StageStatus::Active, $tree['stageA']->fresh()->status);
        $this->assertSame(RoundStatus::Completed, $tree['roundA1']->fresh()->status);
        $this->assertSame(GroupStatus::Completed, $tree['groupA1']->fresh()->status);
        $this->assertSame(MatchStatus::Completed, $tree['matchA1Scheduled']->fresh()->status);
        $this->assertSame(MatchStatus::Cancelled, $tree['matchA1Cancelled']->fresh()->status);
        $this->assertSame(MatchStatus::Scheduled, $tree['sharedMatch']->fresh()->status);
    }

    public function test_completing_group_cascades_to_matches_and_waits_for_shared_groups(): void
    {
        $tree = $this->createTournamentTree();

        app(GroupRepositoryInterface::class)->update($tree['groupA1'], [
            'status' => GroupStatus::Completed->value,
        ]);

        $this->assertSame(GroupStatus::Completed, $tree['groupA1']->fresh()->status);
        $this->assertSame(MatchStatus::Completed, $tree['matchA1Scheduled']->fresh()->status);
        $this->assertSame(MatchStatus::Completed, $tree['matchA1Live']->fresh()->status);
        $this->assertSame(MatchStatus::Cancelled, $tree['matchA1Cancelled']->fresh()->status);
        $this->assertSame(MatchStatus::Scheduled, $tree['sharedMatch']->fresh()->status);

        // Once the other linked group completes, the shared match completes too.
        app(GroupRepositoryInterface::class)->update($tree['groupB1'], [
            'status' => GroupStatus::Completed->value,
        ]);

        $this->assertSame(MatchStatus::Completed, $tree['sharedMatch']->fresh()->status);
    }

    public function test_updating_tournament_via_dto_to_completed_cascades_and_preserves_existing_ended_at(): void
    {
        $tree = $this->createTournamentTree();
        $originalEndedAt = now()->subDay()->startOfSecond();

        $tree['matchA1Scheduled']->update([
            'status'   => MatchStatus::Completed->value,
            'ended_at' => $originalEndedAt,
        ]);

        app(TournamentRepositoryInterface::class)->update(
            $tree['tournament'],
            \App\DTOs\UpdateTournamentDTO::fromArray(['status' => TournamentStatus::Completed->value]),
        );

        $this->assertSame(TournamentStatus::Completed, $tree['tournament']->fresh()->status);
        $this->assertSame(StageStatus::Completed, $tree['stageA']->fresh()->status);
        $this->assertSame(RoundStatus::Completed, $tree['roundA1']->fresh()->status);
        $this->assertSame(GroupStatus::Completed, $tree['groupA1']->fresh()->status);
        $this->assertSame(MatchStatus::Completed, $tree['matchA1Live']->fresh()->status);
        $this->assertSame(MatchStatus::Cancelled, $tree['matchA1Cancelled']->fresh()->status);
        $this->assertSame(
            $originalEndedAt->toDateTimeString(),
            $tree['matchA1Scheduled']->fresh()->ended_at?->toDateTimeString(),
        );
    }

    /**
     * @return array<string, mixed>
     */
    private function createTournamentTree(): array
    {
        $user = User::query()->first() ?? User::factory()->create();
        $game = Game::query()->first() ?? Game::query()->create(['name' => 'BGMI Test', 'slug' => 'bgmi-test-'.uniqid()]);

        $tournament = Tournament::query()->create([
            'created_by'      => $user->id,
            'game_id'         => $game->id,
            'name'            => 'Cascade Test Cup '.uniqid(),
            'slug'            => 'cascade-test-cup-'.uniqid(),
            'mode'            => 'squad',
            'tournament_type' => 'battle_royale',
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
