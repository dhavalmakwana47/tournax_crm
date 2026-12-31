<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Actions\Tournament\GetTournamentLeaderboardsAction;
use App\Actions\Tournament\GetTournamentPlayerLeaderboardsAction;
use App\Enums\PollScope;
use App\Enums\PollStatus;
use App\Enums\PollVoterScope;
use App\Enums\TournamentMode;
use App\Enums\TournamentStatus;
use App\Enums\TournamentType;
use App\Models\Game;
use App\Models\Tournament;
use App\Models\TournamentPoll;
use App\Models\TournamentPollOption;
use App\Models\TournamentPollVote;
use App\Models\User;
use App\Repositories\Contracts\TournamentPollRepositoryInterface;
use App\Repositories\Contracts\TournamentRepositoryInterface;
use Illuminate\Database\Eloquent\Collection as EloquentCollection;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Mockery;
use Spatie\Permission\Middleware\RoleMiddleware;
use Tests\TestCase;

class TournamentVotingTest extends TestCase
{
    public function test_organizer_can_create_and_close_tournament_poll(): void
    {
        $organizer = new User(['name' => 'Alpha Org', 'email' => 'org@example.com']);
        $organizer->id = 10;
        $organizer->setRelation('roles', new EloquentCollection());

        $tournament = new Tournament([
            'name' => 'BGMI Winter Series',
            'slug' => 'bgmi-winter-series',
            'created_by' => 10,
            'status' => TournamentStatus::Published,
        ]);
        $tournament->id = 20;

        $opt1 = new TournamentPollOption(['poll_id' => 5, 'label' => 'Team Soul', 'display_order' => 0, 'votes_count' => 0]);
        $opt1->id = 101;
        $opt2 = new TournamentPollOption(['poll_id' => 5, 'label' => 'GodLike', 'display_order' => 1, 'votes_count' => 0]);
        $opt2->id = 102;

        $createdPoll = new TournamentPoll([
            'tournament_id' => 20,
            'created_by' => 10,
            'title' => 'Fan Favorite Squad?',
            'scope' => PollScope::Tournament,
            'voter_scope' => PollVoterScope::Public,
            'status' => PollStatus::Active,
        ]);
        $createdPoll->id = 5;
        $createdPoll->setRelation('options', new EloquentCollection([$opt1, $opt2]));

        $closedPoll = clone $createdPoll;
        $closedPoll->status = PollStatus::Closed;
        $closedPoll->setRelation('options', new EloquentCollection([$opt1, $opt2]));

        $tournamentRepo = Mockery::mock(TournamentRepositoryInterface::class);
        $tournamentRepo->shouldReceive('findById')->twice()->with(20)->andReturn($tournament);
        $this->app->instance(TournamentRepositoryInterface::class, $tournamentRepo);

        DB::shouldReceive('transaction')->once()->andReturnUsing(static fn (callable $cb) => $cb());

        $pollRepo = Mockery::mock(TournamentPollRepositoryInterface::class);
        $pollRepo->shouldReceive('createPollWithOptions')
            ->once()
            ->with(
                Mockery::on(static fn (array $attrs): bool => $attrs['tournament_id'] === 20
                    && $attrs['title'] === 'Fan Favorite Squad?'
                    && $attrs['scope'] === PollScope::Tournament
                    && $attrs['voter_scope'] === PollVoterScope::Public),
                Mockery::on(static fn (array $opts): bool => count($opts) === 2 && $opts[0]['label'] === 'Team Soul')
            )
            ->andReturn($createdPoll);
        $pollRepo->shouldReceive('findByIdForTournament')->once()->with(5, 20)->andReturn($createdPoll);
        $pollRepo->shouldReceive('updateStatus')->once()->with($createdPoll, PollStatus::Closed)->andReturn($closedPoll);
        $this->app->instance(TournamentPollRepositoryInterface::class, $pollRepo);

        $this->withoutMiddleware(RoleMiddleware::class)
            ->actingAs($organizer)
            ->postJson('/organizer/tournaments/20/polls', [
                'title' => 'Fan Favorite Squad?',
                'scope' => 'tournament',
                'voter_scope' => 'public',
                'options' => [
                    ['label' => 'Team Soul'],
                    ['label' => 'GodLike'],
                ],
            ])
            ->assertCreated()
            ->assertJsonPath('data.id', 5)
            ->assertJsonPath('data.title', 'Fan Favorite Squad?')
            ->assertJsonPath('data.options.0.label', 'Team Soul');

        $this->withoutMiddleware(RoleMiddleware::class)
            ->actingAs($organizer)
            ->patchJson('/organizer/tournaments/20/polls/5/status', [
                'status' => 'closed',
            ])
            ->assertOk()
            ->assertJsonPath('data.status', 'closed');
    }

    public function test_organizer_can_update_poll_configuration(): void
    {
        $organizer = new User(['name' => 'Alpha Org', 'email' => 'org@example.com']);
        $organizer->id = 10;
        $organizer->setRelation('roles', new EloquentCollection());

        $tournament = new Tournament([
            'name' => 'BGMI Winter Series',
            'slug' => 'bgmi-winter-series',
            'created_by' => 10,
            'status' => TournamentStatus::Published,
        ]);
        $tournament->id = 20;

        $existingPoll = new TournamentPoll([
            'tournament_id' => 20,
            'created_by' => 10,
            'title' => 'Old Title',
            'scope' => PollScope::Tournament,
            'voter_scope' => PollVoterScope::Public,
            'allow_multiple' => false,
            'status' => PollStatus::Active,
        ]);
        $existingPoll->id = 5;

        $opt1 = new TournamentPollOption(['poll_id' => 5, 'label' => 'Team Soul Updated', 'display_order' => 0, 'votes_count' => 3]);
        $opt1->id = 101;
        $opt2 = new TournamentPollOption(['poll_id' => 5, 'label' => 'Entity Gaming', 'display_order' => 1, 'votes_count' => 0]);
        $opt2->id = 103;

        $updatedPoll = new TournamentPoll([
            'tournament_id' => 20,
            'created_by' => 10,
            'title' => 'Updated Squad Vote',
            'scope' => PollScope::Tournament,
            'voter_scope' => PollVoterScope::Authenticated,
            'allow_multiple' => true,
            'max_selections' => 2,
            'status' => PollStatus::Active,
        ]);
        $updatedPoll->id = 5;
        $updatedPoll->setRelation('options', new EloquentCollection([$opt1, $opt2]));

        $tournamentRepo = Mockery::mock(TournamentRepositoryInterface::class);
        $tournamentRepo->shouldReceive('findById')->once()->with(20)->andReturn($tournament);
        $this->app->instance(TournamentRepositoryInterface::class, $tournamentRepo);

        DB::shouldReceive('transaction')->once()->andReturnUsing(static fn (callable $cb) => $cb());

        $pollRepo = Mockery::mock(TournamentPollRepositoryInterface::class);
        $pollRepo->shouldReceive('findByIdForTournament')->once()->with(5, 20)->andReturn($existingPoll);
        $pollRepo->shouldReceive('updatePollWithOptions')
            ->once()
            ->with(
                $existingPoll,
                Mockery::on(static fn (array $attrs): bool => $attrs['title'] === 'Updated Squad Vote'
                    && $attrs['voter_scope'] === PollVoterScope::Authenticated
                    && $attrs['allow_multiple'] === true
                    && $attrs['max_selections'] === 2),
                Mockery::on(static fn (array $opts): bool => count($opts) === 2
                    && $opts[0]['id'] === 101
                    && $opts[1]['id'] === null)
            )
            ->andReturn($updatedPoll);
        $this->app->instance(TournamentPollRepositoryInterface::class, $pollRepo);

        $this->withoutMiddleware(RoleMiddleware::class)
            ->actingAs($organizer)
            ->putJson('/organizer/tournaments/20/polls/5', [
                'title' => 'Updated Squad Vote',
                'scope' => 'tournament',
                'voter_scope' => 'authenticated',
                'allow_multiple' => true,
                'max_selections' => 2,
                'options' => [
                    ['id' => 101, 'label' => 'Team Soul Updated'],
                    ['label' => 'Entity Gaming'],
                ],
            ])
            ->assertOk()
            ->assertJsonPath('data.title', 'Updated Squad Vote')
            ->assertJsonPath('data.allow_multiple', true)
            ->assertJsonPath('data.max_selections', 2)
            ->assertJsonPath('data.options.0.votes_count', 3);
    }

    public function test_non_owner_organizer_is_rejected_from_creating_poll(): void
    {
        $otherUser = new User(['name' => 'Intruder', 'email' => 'other@example.com']);
        $otherUser->id = 99;
        $otherUser->setRelation('roles', new EloquentCollection());

        $tournament = new Tournament([
            'name' => 'Locked Cup',
            'slug' => 'locked-cup',
            'created_by' => 10,
            'status' => TournamentStatus::Published,
        ]);
        $tournament->id = 21;

        $tournamentRepo = Mockery::mock(TournamentRepositoryInterface::class);
        $tournamentRepo->shouldReceive('findById')->once()->with(21)->andReturn($tournament);
        $this->app->instance(TournamentRepositoryInterface::class, $tournamentRepo);

        $this->withoutMiddleware(RoleMiddleware::class)
            ->actingAs($otherUser)
            ->postJson('/organizer/tournaments/21/polls', [
                'title' => 'Unauthorized Poll',
                'scope' => 'tournament',
                'voter_scope' => 'public',
                'options' => [
                    ['label' => 'A'],
                    ['label' => 'B'],
                ],
            ])
            ->assertStatus(403);
    }

    public function test_public_tournament_detail_includes_polls_and_allows_single_public_vote(): void
    {
        $game = new Game(['name' => 'BGMI', 'slug' => 'bgmi']);
        $game->id = 1;

        $creator = new User(['name' => 'Alpha Org']);
        $creator->id = 10;
        $creator->setRelation('organization', null);

        $tournament = new Tournament([
            'name' => 'BGMI Pro Cup',
            'slug' => 'bgmi-pro-cup',
            'mode' => TournamentMode::Squad,
            'tournament_type' => TournamentType::BattleRoyale,
            'status' => TournamentStatus::Live,
        ]);
        $tournament->id = 30;
        $tournament->setRelation('game', $game);
        $tournament->setRelation('creator', $creator);
        $tournament->setRelation('settings', null);
        $tournament->setRelation('stages', new EloquentCollection());
        $tournament->setRelation('tournamentTeams', new EloquentCollection());
        $tournament->setRelation('awards', new EloquentCollection());

        $opt1 = new TournamentPollOption(['poll_id' => 11, 'label' => 'Erangel', 'display_order' => 0, 'votes_count' => 0]);
        $opt1->id = 201;
        $opt2 = new TournamentPollOption(['poll_id' => 11, 'label' => 'Miramar', 'display_order' => 1, 'votes_count' => 0]);
        $opt2->id = 202;

        $pollBefore = new TournamentPoll([
            'tournament_id' => 30,
            'title' => 'Next Map Choice?',
            'scope' => PollScope::Tournament,
            'voter_scope' => PollVoterScope::Public,
            'status' => PollStatus::Active,
        ]);
        $pollBefore->id = 11;
        $pollBefore->setRelation('options', new EloquentCollection([$opt1, $opt2]));

        $opt1After = clone $opt1;
        $opt1After->votes_count = 1;
        $pollAfter = clone $pollBefore;
        $pollAfter->setRelation('options', new EloquentCollection([$opt1After, $opt2]));

        $tournamentRepo = Mockery::mock(TournamentRepositoryInterface::class);
        $tournamentRepo->shouldReceive('findPublicShowcaseBySlug')
            ->times(3)
            ->with('bgmi-pro-cup', Mockery::any())
            ->andReturn($tournament);
        $this->app->instance(TournamentRepositoryInterface::class, $tournamentRepo);

        $lbAction = Mockery::mock(GetTournamentLeaderboardsAction::class);
        $lbAction->shouldReceive('handle')->once()->with($tournament)->andReturn([]);
        $this->app->instance(GetTournamentLeaderboardsAction::class, $lbAction);

        $playerLbAction = Mockery::mock(GetTournamentPlayerLeaderboardsAction::class);
        $playerLbAction->shouldReceive('handle')->once()->with($tournament)->andReturn(['tournament' => [], 'stages' => [], 'rounds' => [], 'groups' => [], 'matches' => []]);
        $this->app->instance(GetTournamentPlayerLeaderboardsAction::class, $playerLbAction);

        DB::shouldReceive('transaction')->once()->andReturnUsing(static fn (callable $cb) => $cb());

        $pollRepo = Mockery::mock(TournamentPollRepositoryInterface::class);
        $pollRepo->shouldReceive('listByTournament')->once()->with(30)->andReturn(new Collection([$pollBefore]));
        $pollRepo->shouldReceive('getVoterChoiceMap')->once()->with([11], Mockery::type('string'))->andReturn([]);

        // First vote succeeds
        $pollRepo->shouldReceive('findByIdForTournament')->once()->with(11, 30)->andReturn($pollBefore);
        $pollRepo->shouldReceive('hasVoterVoted')->once()->with(11, Mockery::type('string'))->andReturn(false);
        $pollRepo->shouldReceive('findOptionsForPoll')->once()->with([201], 11)->andReturn(new Collection([$opt1]));
        $pollRepo->shouldReceive('recordVotes')->once();
        $pollRepo->shouldReceive('findByIdForTournament')->once()->with(11, 30)->andReturn($pollAfter);

        // Duplicate vote is rejected
        $pollRepo->shouldReceive('findByIdForTournament')->once()->with(11, 30)->andReturn($pollAfter);
        $pollRepo->shouldReceive('hasVoterVoted')->once()->with(11, Mockery::type('string'))->andReturn(true);

        $this->app->instance(TournamentPollRepositoryInterface::class, $pollRepo);

        $this->get('/tournaments/bgmi-pro-cup?tab=voting')
            ->assertOk()
            ->assertSee('Next Map Choice?', false);

        $this->postJson('/tournaments/bgmi-pro-cup/polls/11/vote', ['option_ids' => [201]])
            ->assertOk()
            ->assertCookie('tnx_voter')
            ->assertJsonPath('data.total_votes', 1)
            ->assertJsonPath('data.user_voted_option_ids.0', 201)
            ->assertJsonPath('data.options.0.percentage', 100);

        $this->postJson('/tournaments/bgmi-pro-cup/polls/11/vote', ['option_ids' => [201]])
            ->assertStatus(422)
            ->assertJsonPath('message', 'You have already submitted your vote for this poll.');
    }

    public function test_multi_select_poll_accepts_multiple_options_and_enforces_max_limit(): void
    {
        $tournament = new Tournament([
            'name' => 'Multi Vote Cup',
            'slug' => 'multi-vote-cup',
            'status' => TournamentStatus::Live,
        ]);
        $tournament->id = 45;

        $opt1 = new TournamentPollOption(['poll_id' => 15, 'label' => 'Erangel', 'display_order' => 0, 'votes_count' => 0]);
        $opt1->id = 301;
        $opt2 = new TournamentPollOption(['poll_id' => 15, 'label' => 'Miramar', 'display_order' => 1, 'votes_count' => 0]);
        $opt2->id = 302;
        $opt3 = new TournamentPollOption(['poll_id' => 15, 'label' => 'Sanhok', 'display_order' => 2, 'votes_count' => 0]);
        $opt3->id = 303;

        $pollBefore = new TournamentPoll([
            'tournament_id' => 45,
            'title' => 'Pick top 2 maps',
            'scope' => PollScope::Tournament,
            'voter_scope' => PollVoterScope::Public,
            'allow_multiple' => true,
            'max_selections' => 2,
            'status' => PollStatus::Active,
        ]);
        $pollBefore->id = 15;
        $pollBefore->setRelation('options', new EloquentCollection([$opt1, $opt2, $opt3]));

        $opt1After = clone $opt1;
        $opt1After->votes_count = 1;
        $opt2After = clone $opt2;
        $opt2After->votes_count = 1;
        $pollAfter = clone $pollBefore;
        $pollAfter->setRelation('options', new EloquentCollection([$opt1After, $opt2After, $opt3]));

        $tournamentRepo = Mockery::mock(TournamentRepositoryInterface::class);
        $tournamentRepo->shouldReceive('findPublicShowcaseBySlug')
            ->twice()
            ->with('multi-vote-cup', Mockery::any())
            ->andReturn($tournament);
        $this->app->instance(TournamentRepositoryInterface::class, $tournamentRepo);

        DB::shouldReceive('transaction')->once()->andReturnUsing(static fn (callable $cb) => $cb());

        $pollRepo = Mockery::mock(TournamentPollRepositoryInterface::class);
        // Exceeds max_selections (3 > 2)
        $pollRepo->shouldReceive('findByIdForTournament')->once()->with(15, 45)->andReturn($pollBefore);
        $pollRepo->shouldReceive('hasVoterVoted')->once()->with(15, Mockery::type('string'))->andReturn(false);

        // Valid 2 selections
        $pollRepo->shouldReceive('findByIdForTournament')->once()->with(15, 45)->andReturn($pollBefore);
        $pollRepo->shouldReceive('hasVoterVoted')->once()->with(15, Mockery::type('string'))->andReturn(false);
        $pollRepo->shouldReceive('findOptionsForPoll')->once()->with([301, 302], 15)->andReturn(new Collection([$opt1, $opt2]));
        $pollRepo->shouldReceive('recordVotes')->once();
        $pollRepo->shouldReceive('findByIdForTournament')->once()->with(15, 45)->andReturn($pollAfter);
        $this->app->instance(TournamentPollRepositoryInterface::class, $pollRepo);

        $this->postJson('/tournaments/multi-vote-cup/polls/15/vote', ['option_ids' => [301, 302, 303]])
            ->assertStatus(422)
            ->assertJsonPath('message', 'You can select at most 2 options in this poll.');

        $this->postJson('/tournaments/multi-vote-cup/polls/15/vote', ['option_ids' => [301, 302]])
            ->assertOk()
            ->assertJsonPath('data.allow_multiple', true)
            ->assertJsonPath('data.total_votes', 2)
            ->assertJsonPath('data.user_voted_option_ids', [301, 302]);
    }

    public function test_participants_only_poll_rejects_guest_and_non_participant_user(): void
    {
        $tournament = new Tournament([
            'name' => 'Squad Finals',
            'slug' => 'squad-finals',
            'status' => TournamentStatus::Live,
        ]);
        $tournament->id = 40;

        $poll = new TournamentPoll([
            'tournament_id' => 40,
            'title' => 'Finals Tiebreaker Vote',
            'scope' => PollScope::Tournament,
            'voter_scope' => PollVoterScope::Participants,
            'status' => PollStatus::Active,
        ]);
        $poll->id = 12;

        $tournamentRepo = Mockery::mock(TournamentRepositoryInterface::class);
        $tournamentRepo->shouldReceive('findPublicShowcaseBySlug')
            ->twice()
            ->with('squad-finals', Mockery::any())
            ->andReturn($tournament);
        $this->app->instance(TournamentRepositoryInterface::class, $tournamentRepo);

        $pollRepo = Mockery::mock(TournamentPollRepositoryInterface::class);
        $pollRepo->shouldReceive('findByIdForTournament')->twice()->with(12, 40)->andReturn($poll);
        $pollRepo->shouldReceive('isUserParticipantInTournament')->once()->with(40, 55)->andReturn(false);
        $this->app->instance(TournamentPollRepositoryInterface::class, $pollRepo);

        // Guest rejected with 401
        $this->postJson('/tournaments/squad-finals/polls/12/vote', ['option_id' => 1])
            ->assertStatus(401);

        // Non-participant authenticated user rejected with 403
        $outsider = new User(['name' => 'Outsider', 'email' => 'outsider@example.com']);
        $outsider->id = 55;
        $outsider->setRelation('roles', new EloquentCollection());

        $this->actingAs($outsider)
            ->postJson('/tournaments/squad-finals/polls/12/vote', ['option_id' => 1])
            ->assertStatus(403)
            ->assertJsonPath('message', 'Only approved squad players registered in this tournament can vote on this poll.');
    }
}
