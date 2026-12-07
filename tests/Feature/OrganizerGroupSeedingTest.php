<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Actions\Tournament\CreateGroupAction;
use App\DTOs\CreateGroupDTO;
use App\Enums\RoleEnum;
use App\Exceptions\GroupException;
use App\Exceptions\MatchException;
use App\Http\Requests\Tournament\AddGroupTeamRequest;
use App\Http\Requests\Tournament\AddMatchTeamRequest;
use App\Http\Requests\Tournament\GenerateGroupsRequest;
use App\Http\Requests\Tournament\RemoveGroupTeamRequest;
use App\Http\Requests\Tournament\RemoveMatchTeamRequest;
use App\Models\GameMatch;
use App\Models\Group;
use App\Models\Round;
use App\Models\Stage;
use App\Models\SubscriptionFeature;
use App\Models\SubscriptionPlan;
use App\Models\Tournament;
use App\Models\User;
use App\Models\UserSubscription;
use App\Repositories\Contracts\GroupRepositoryInterface;
use App\Repositories\Contracts\MatchRepositoryInterface;
use App\Repositories\Contracts\PlanQuotaRepositoryInterface;
use App\Repositories\Contracts\RoundRepositoryInterface;
use App\Repositories\Contracts\TeamRepositoryInterface;
use App\Services\GroupService;
use App\Services\MatchService;
use App\Services\PlanQuotaService;
use Illuminate\Database\Eloquent\Collection as EloquentCollection;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Mockery;
use Tests\TestCase;

class OrganizerGroupSeedingTest extends TestCase
{
    public function test_guest_cannot_assign_or_remove_group_teams(): void
    {
        $this->post('/organizer/groups/assign-team', [
            'group_id' => 1,
            'team_id'  => 2,
        ])->assertRedirect(route('portal.login', ['role' => 'organizer']));

        $this->post('/organizer/groups/remove-team', [
            'group_id' => 1,
            'team_id'  => 2,
        ])->assertRedirect(route('portal.login', ['role' => 'organizer']));
    }

    public function test_group_service_rejects_unregistered_team_with_400_exception(): void
    {
        $group = $this->makeGroupWithTournament(groupId: 5, tournamentId: 99);

        $groupRepo = Mockery::mock(GroupRepositoryInterface::class);
        $groupRepo->shouldNotReceive('addTeam');

        $teamRepo = Mockery::mock(TeamRepositoryInterface::class);
        $teamRepo->shouldReceive('isRegistered')
            ->once()
            ->with(42, 99)
            ->andReturn(false);

        $service = new GroupService($groupRepo, $teamRepo);

        try {
            $service->addTeam($group, 42, 1);
            $this->fail('Expected GroupException was not thrown.');
        } catch (GroupException $e) {
            $this->assertSame(400, $e->getStatusCode());
            $this->assertSame('This team is not registered in the tournament.', $e->getMessage());
        }
    }

    public function test_group_service_rejects_duplicate_team_assignment_with_400_exception(): void
    {
        $group = $this->makeGroupWithTournament(groupId: 5, tournamentId: 99);

        $groupRepo = Mockery::mock(GroupRepositoryInterface::class);
        $groupRepo->shouldReceive('hasTeam')
            ->once()
            ->with($group, 42)
            ->andReturn(true);
        $groupRepo->shouldNotReceive('addTeam');

        $teamRepo = Mockery::mock(TeamRepositoryInterface::class);
        $teamRepo->shouldReceive('isRegistered')
            ->once()
            ->with(42, 99)
            ->andReturn(true);

        $service = new GroupService($groupRepo, $teamRepo);

        try {
            $service->addTeam($group, 42, 1);
            $this->fail('Expected GroupException was not thrown.');
        } catch (GroupException $e) {
            $this->assertSame(400, $e->getStatusCode());
            $this->assertSame('This team is already assigned to this group.', $e->getMessage());
        }
    }

    public function test_group_service_assigns_valid_registered_team(): void
    {
        $group = $this->makeGroupWithTournament(groupId: 5, tournamentId: 99);

        $groupRepo = Mockery::mock(GroupRepositoryInterface::class);
        $groupRepo->shouldReceive('hasTeam')
            ->once()
            ->with($group, 42)
            ->andReturn(false);
        $groupRepo->shouldReceive('addTeam')
            ->once()
            ->with($group, 42, 3);

        $teamRepo = Mockery::mock(TeamRepositoryInterface::class);
        $teamRepo->shouldReceive('isRegistered')
            ->once()
            ->with(42, 99)
            ->andReturn(true);

        $service = new GroupService($groupRepo, $teamRepo);
        $service->addTeam($group, 42, 3);

        $this->assertTrue(true);
    }

    public function test_group_service_blocks_removal_when_team_has_recorded_match_results(): void
    {
        $group = $this->makeGroupWithTournament(groupId: 5, tournamentId: 99);

        $groupRepo = Mockery::mock(GroupRepositoryInterface::class);
        $groupRepo->shouldReceive('hasTeam')
            ->once()
            ->with($group, 42)
            ->andReturn(true);
        $groupRepo->shouldReceive('hasMatchResultsForTeam')
            ->once()
            ->with(5, 42)
            ->andReturn(true);
        $groupRepo->shouldNotReceive('removeTeam');

        $teamRepo = Mockery::mock(TeamRepositoryInterface::class);

        $service = new GroupService($groupRepo, $teamRepo);

        try {
            $service->removeTeam($group, 42);
            $this->fail('Expected GroupException was not thrown.');
        } catch (GroupException $e) {
            $this->assertSame(400, $e->getStatusCode());
            $this->assertSame(
                'Cannot remove a team that already has recorded match results in this group. Reset match results first.',
                $e->getMessage()
            );
        }
    }

    public function test_group_service_removes_assigned_team_without_match_results(): void
    {
        $group = $this->makeGroupWithTournament(groupId: 5, tournamentId: 99);

        $groupRepo = Mockery::mock(GroupRepositoryInterface::class);
        $groupRepo->shouldReceive('hasTeam')
            ->once()
            ->with($group, 42)
            ->andReturn(true);
        $groupRepo->shouldReceive('hasMatchResultsForTeam')
            ->once()
            ->with(5, 42)
            ->andReturn(false);
        $groupRepo->shouldReceive('removeTeam')
            ->once()
            ->with($group, 42);

        $teamRepo = Mockery::mock(TeamRepositoryInterface::class);

        $service = new GroupService($groupRepo, $teamRepo);
        $service->removeTeam($group, 42);

        $this->assertTrue(true);
    }

    public function test_web_assign_to_group_routes_through_group_service_and_flashes_error_on_duplicate(): void
    {
        $organizer = $this->makeOrganizerUser();
        $group = $this->makeGroupWithTournament(groupId: 5, tournamentId: 99);

        $this->app->bind(AddGroupTeamRequest::class, fn () => new class extends AddGroupTeamRequest {
            public function authorize(): bool
            {
                return true;
            }

            public function rules(): array
            {
                return [
                    'group_id' => ['required', 'integer'],
                    'team_id'  => ['required', 'integer'],
                    'seed'     => ['sometimes', 'nullable', 'integer', 'min:1'],
                ];
            }
        });

        $groupRepo = Mockery::mock(GroupRepositoryInterface::class);
        $groupRepo->shouldReceive('findById')->once()->with(5)->andReturn($group);
        $groupRepo->shouldReceive('hasTeam')->once()->with($group, 42)->andReturn(true);
        $groupRepo->shouldNotReceive('addTeam');

        $teamRepo = Mockery::mock(TeamRepositoryInterface::class);
        $teamRepo->shouldReceive('isRegistered')->once()->with(42, 99)->andReturn(true);

        $this->app->instance(GroupRepositoryInterface::class, $groupRepo);
        $this->app->instance(TeamRepositoryInterface::class, $teamRepo);

        $response = $this->actingAs($organizer)
            ->from('/organizer/tournaments/99')
            ->post('/organizer/groups/assign-team', [
                'group_id' => 5,
                'team_id'  => 42,
                'seed'     => 1,
            ]);

        $response->assertRedirect('/organizer/tournaments/99');
        $response->assertSessionHas('error', 'This team is already assigned to this group.');
    }

    public function test_web_remove_from_group_routes_through_group_service_and_flashes_error_when_scored(): void
    {
        $organizer = $this->makeOrganizerUser();
        $group = $this->makeGroupWithTournament(groupId: 5, tournamentId: 99);

        $this->app->bind(RemoveGroupTeamRequest::class, fn () => new class extends RemoveGroupTeamRequest {
            public function authorize(): bool
            {
                return true;
            }

            public function rules(): array
            {
                return [
                    'group_id' => ['required', 'integer'],
                    'team_id'  => ['required', 'integer'],
                ];
            }
        });

        $groupRepo = Mockery::mock(GroupRepositoryInterface::class);
        $groupRepo->shouldReceive('findById')->once()->with(5)->andReturn($group);
        $groupRepo->shouldReceive('hasTeam')->once()->with($group, 42)->andReturn(true);
        $groupRepo->shouldReceive('hasMatchResultsForTeam')->once()->with(5, 42)->andReturn(true);
        $groupRepo->shouldNotReceive('removeTeam');

        $teamRepo = Mockery::mock(TeamRepositoryInterface::class);

        $this->app->instance(GroupRepositoryInterface::class, $groupRepo);
        $this->app->instance(TeamRepositoryInterface::class, $teamRepo);

        $response = $this->actingAs($organizer)
            ->from('/organizer/tournaments/99')
            ->post('/organizer/groups/remove-team', [
                'group_id' => 5,
                'team_id'  => 42,
            ]);

        $response->assertRedirect('/organizer/tournaments/99');
        $response->assertSessionHas('error', 'Cannot remove a team that already has recorded match results in this group. Reset match results first.');
    }

    public function test_web_remove_from_group_succeeds_and_flashes_success_when_allowed(): void
    {
        $organizer = $this->makeOrganizerUser();
        $group = $this->makeGroupWithTournament(groupId: 5, tournamentId: 99);

        $this->app->bind(RemoveGroupTeamRequest::class, fn () => new class extends RemoveGroupTeamRequest {
            public function authorize(): bool
            {
                return true;
            }

            public function rules(): array
            {
                return [
                    'group_id' => ['required', 'integer'],
                    'team_id'  => ['required', 'integer'],
                ];
            }
        });

        $groupRepo = Mockery::mock(GroupRepositoryInterface::class);
        $groupRepo->shouldReceive('findById')->once()->with(5)->andReturn($group);
        $groupRepo->shouldReceive('hasTeam')->once()->with($group, 42)->andReturn(true);
        $groupRepo->shouldReceive('hasMatchResultsForTeam')->once()->with(5, 42)->andReturn(false);
        $groupRepo->shouldReceive('removeTeam')->once()->with($group, 42);

        $teamRepo = Mockery::mock(TeamRepositoryInterface::class);

        $this->app->instance(GroupRepositoryInterface::class, $groupRepo);
        $this->app->instance(TeamRepositoryInterface::class, $teamRepo);

        $response = $this->actingAs($organizer)
            ->from('/organizer/tournaments/99')
            ->post('/organizer/groups/remove-team', [
                'group_id' => 5,
                'team_id'  => 42,
            ]);

        $response->assertRedirect('/organizer/tournaments/99');
        $response->assertSessionHas('success', 'Team removed from Group A.');
    }

    public function test_generate_groups_skips_existing_group_names_and_uses_next_display_order(): void
    {
        $organizer = $this->makeOrganizerUser();

        $tournament = new Tournament(['name' => 'BGIS Test', 'created_by' => 10]);
        $tournament->id = 99;

        $stage = new Stage(['tournament_id' => 99]);
        $stage->id = 10;
        $stage->setRelation('tournament', $tournament);

        // Simulate Group A deleted, Group B remaining with display_order = 2
        $remainingGroupB = new Group([
            'round_id'      => 20,
            'name'          => 'Group B',
            'display_order' => 2,
        ]);
        $remainingGroupB->id = 55;

        $round = new Round(['stage_id' => 10, 'name' => 'Round 1', 'number_of_groups' => 2]);
        $round->id = 20;
        $round->setRelation('stage', $stage);
        $round->setRelation('groups', new EloquentCollection([$remainingGroupB]));

        $this->app->bind(GenerateGroupsRequest::class, fn () => new class extends GenerateGroupsRequest {
            public function authorize(): bool
            {
                return true;
            }

            public function rules(): array
            {
                return [
                    'round_id' => ['required', 'integer'],
                    'count'    => ['nullable', 'integer', 'min:1'],
                ];
            }
        });

        $roundRepo = Mockery::mock(RoundRepositoryInterface::class);
        $roundRepo->shouldReceive('findById')->once()->with(20)->andReturn($round);

        $groupRepo = Mockery::mock(GroupRepositoryInterface::class);
        $groupRepo->shouldReceive('nextDisplayOrder')->once()->with(20)->andReturn(3);

        $captured = [];
        $createAction = Mockery::mock(CreateGroupAction::class);
        $createAction->shouldReceive('handle')
            ->once()
            ->withArgs(function (CreateGroupDTO $dto) use (&$captured): bool {
                $captured[] = ['name' => $dto->name, 'display_order' => $dto->displayOrder];

                return true;
            })
            ->andReturn($remainingGroupB);

        $proPlan = new SubscriptionPlan(['slug' => 'pro-organizer', 'name' => 'Pro', 'price' => 19, 'is_active' => true, 'max_teams' => 512, 'max_tournaments' => 10]);
        $autoGenFeature = new SubscriptionFeature(['name' => 'Auto-Generate Groups & Matches']);
        $autoGenFeature->setRelation('pivot', (object) ['value' => 'Yes']);
        $proPlan->setRelation('features', new EloquentCollection([$autoGenFeature]));

        $sub = new UserSubscription(['user_id' => 10, 'status' => 'active']);
        $sub->setRelation('plan', $proPlan);

        $quotaRepo = Mockery::mock(PlanQuotaRepositoryInterface::class);
        $quotaRepo->shouldReceive('findActiveUserSubscription')->once()->with(10)->andReturn($sub);
        $quotaRepo->shouldReceive('countActiveTournamentsForOrganizer')->once()->with(10, ['draft', 'published', 'live'])->andReturn(0);

        $this->app->instance(RoundRepositoryInterface::class, $roundRepo);
        $this->app->instance(GroupRepositoryInterface::class, $groupRepo);
        $this->app->instance(CreateGroupAction::class, $createAction);
        $this->app->instance(PlanQuotaService::class, new PlanQuotaService($quotaRepo));

        $response = $this->actingAs($organizer)
            ->post('/organizer/groups/generate', [
                'round_id' => 20,
                'count'    => 2,
            ]);

        $response->assertRedirect('/organizer/tournaments/99');
        $this->assertSame([['name' => 'Group A', 'display_order' => 3]], $captured);
    }

    public function test_match_service_blocks_removing_team_with_recorded_results_and_controller_flashes_error(): void
    {
        $group = $this->makeGroupWithTournament(groupId: 5, tournamentId: 99);

        $inMatchQuery = Mockery::mock(BelongsToMany::class);
        $inMatchQuery->shouldReceive('where')->with('team_id', 42)->andReturnSelf();
        $inMatchQuery->shouldReceive('exists')->andReturn(true);

        $match = Mockery::mock(GameMatch::class)->makePartial();
        $match->id = 48;
        $match->setRelation('group', $group);
        $match->shouldReceive('teams')->once()->andReturn($inMatchQuery);

        $matchRepo = Mockery::mock(MatchRepositoryInterface::class);
        $matchRepo->shouldReceive('hasTeamResults')->once()->with(48, 42)->andReturn(true);
        $matchRepo->shouldNotReceive('removeTeam');

        $service = new MatchService($matchRepo, Mockery::mock(TeamRepositoryInterface::class));

        try {
            $service->removeTeam($match, 42);
            $this->fail('Expected MatchException was not thrown.');
        } catch (MatchException $e) {
            $this->assertSame(400, $e->getStatusCode());
            $this->assertStringContainsString('recorded results in this match', $e->getMessage());
        }

        // Also verify web /organizer/matches/remove-team flashes error cleanly
        $organizer = $this->makeOrganizerUser();
        $this->app->bind(RemoveMatchTeamRequest::class, fn () => new class extends RemoveMatchTeamRequest {
            public function authorize(): bool
            {
                return true;
            }

            public function rules(): array
            {
                return [
                    'match_id' => ['required', 'integer'],
                    'team_id'  => ['required', 'integer'],
                ];
            }
        });

        $inMatchQuery2 = Mockery::mock(BelongsToMany::class);
        $inMatchQuery2->shouldReceive('where')->with('team_id', 42)->andReturnSelf();
        $inMatchQuery2->shouldReceive('exists')->andReturn(true);

        $match2 = Mockery::mock(GameMatch::class)->makePartial();
        $match2->id = 48;
        $match2->setRelation('group', $group);
        $match2->shouldReceive('teams')->once()->andReturn($inMatchQuery2);

        $controllerMatchRepo = Mockery::mock(MatchRepositoryInterface::class);
        $controllerMatchRepo->shouldReceive('findById')->once()->with(48)->andReturn($match2);
        $controllerMatchRepo->shouldReceive('hasTeamResults')->once()->with(48, 42)->andReturn(true);
        $controllerMatchRepo->shouldNotReceive('removeTeam');
        $this->app->instance(MatchRepositoryInterface::class, $controllerMatchRepo);

        $response = $this->actingAs($organizer)
            ->from('/organizer/tournaments/99')
            ->post('/organizer/matches/remove-team', [
                'match_id' => 48,
                'team_id'  => 42,
            ]);

        $response->assertRedirect('/organizer/tournaments/99');
        $response->assertSessionHas('error', 'Cannot remove a team that already has recorded results in this match. Reset match results first.');
    }

    public function test_match_service_removes_unscored_team_via_repository_cleanup(): void
    {
        $inMatchQuery = Mockery::mock(BelongsToMany::class);
        $inMatchQuery->shouldReceive('where')->with('team_id', 42)->andReturnSelf();
        $inMatchQuery->shouldReceive('exists')->andReturn(true);

        $match = Mockery::mock(GameMatch::class)->makePartial();
        $match->id = 48;
        $match->shouldReceive('teams')->once()->andReturn($inMatchQuery);

        $matchRepo = Mockery::mock(MatchRepositoryInterface::class);
        $matchRepo->shouldReceive('hasTeamResults')->once()->with(48, 42)->andReturn(false);
        $matchRepo->shouldReceive('removeTeam')->once()->with($match, 42);

        (new MatchService($matchRepo, Mockery::mock(TeamRepositoryInterface::class)))->removeTeam($match, 42);

        $this->assertTrue(true);
    }

    public function test_match_service_rejects_duplicate_slot_and_request_has_non_conflicting_rules(): void
    {
        $slotRules = (new AddMatchTeamRequest())->rules()['slot'];
        $this->assertContains('required', $slotRules);
        $this->assertContains('max:100', $slotRules);
        $this->assertNotContains('nullable', $slotRules);

        $updateSlotRules = (new \App\Http\Requests\Tournament\UpdateMatchSlotsRequest())->rules()['slots.*.slot'];
        $this->assertContains('max:100', $updateSlotRules);

        $groupBase = $this->makeGroupWithTournament(groupId: 5, tournamentId: 99);
        $round = $groupBase->round;

        $groupTeamsQuery = Mockery::mock(BelongsToMany::class);
        $groupTeamsQuery->shouldReceive('where')->with('team_id', 42)->andReturnSelf();
        $groupTeamsQuery->shouldReceive('exists')->andReturn(true);

        $group = Mockery::mock(Group::class)->makePartial();
        $group->id = 5;
        $group->setRelation('round', $round);
        $group->shouldReceive('teams')->once()->andReturn($groupTeamsQuery);

        $notInMatchQuery = Mockery::mock(BelongsToMany::class);
        $notInMatchQuery->shouldReceive('where')->with('team_id', 42)->andReturnSelf();
        $notInMatchQuery->shouldReceive('exists')->andReturn(false);

        $slotTakenQuery = Mockery::mock(BelongsToMany::class);
        $slotTakenQuery->shouldReceive('wherePivot')->with('slot', 1)->andReturnSelf();
        $slotTakenQuery->shouldReceive('exists')->andReturn(true);

        $match = Mockery::mock(GameMatch::class)->makePartial();
        $match->id = 48;
        $match->setRelation('group', $group);
        $match->shouldReceive('teams')->once()->andReturn($notInMatchQuery);
        $match->shouldReceive('teams')->once()->andReturn($slotTakenQuery);

        $matchRepo = Mockery::mock(MatchRepositoryInterface::class);
        $matchRepo->shouldNotReceive('addTeam');

        $teamRepo = Mockery::mock(TeamRepositoryInterface::class);
        $teamRepo->shouldReceive('isRegistered')->once()->with(42, 99)->andReturn(true);

        $service = new MatchService($matchRepo, $teamRepo);

        try {
            $service->addTeam($match, 42, 1, null);
            $this->fail('Expected MatchException was not thrown.');
        } catch (MatchException $e) {
            $this->assertSame(400, $e->getStatusCode());
            $this->assertSame('Slot #1 is already assigned to another squad in this match.', $e->getMessage());
        }
    }

    private function makeGroupWithTournament(int $groupId, int $tournamentId): Group
    {
        $tournament = new Tournament(['name' => 'BGIS Test']);
        $tournament->id = $tournamentId;

        $stage = new Stage(['tournament_id' => $tournamentId]);
        $stage->id = 10;
        $stage->setRelation('tournament', $tournament);

        $round = new Round(['stage_id' => 10]);
        $round->id = 20;
        $round->setRelation('stage', $stage);

        $group = new Group([
            'round_id' => 20,
            'name'     => 'Group A',
        ]);
        $group->id = $groupId;
        $group->setRelation('round', $round);

        return $group;
    }

    private function makeOrganizerUser(): User
    {
        $user = new class extends User {
            public function hasRole($roles, ?string $guard = null): bool
            {
                return in_array(RoleEnum::Organizer->value, (array) $roles, true);
            }

            public function hasAnyRole(...$roles): bool
            {
                $flat = is_array($roles[0] ?? null) ? $roles[0] : $roles;

                return in_array(RoleEnum::Organizer->value, $flat, true);
            }

            public function getRoleNames(): \Illuminate\Support\Collection
            {
                return collect([RoleEnum::Organizer->value]);
            }
        };
        $user->id = 10;

        return $user;
    }
}
