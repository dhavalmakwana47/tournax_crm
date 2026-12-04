<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Enums\RoleEnum;
use App\Exceptions\GroupException;
use App\Http\Requests\Tournament\AddGroupTeamRequest;
use App\Http\Requests\Tournament\RemoveGroupTeamRequest;
use App\Models\Group;
use App\Models\Round;
use App\Models\Stage;
use App\Models\Tournament;
use App\Models\User;
use App\Repositories\Contracts\GroupRepositoryInterface;
use App\Repositories\Contracts\TeamRepositoryInterface;
use App\Services\GroupService;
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
