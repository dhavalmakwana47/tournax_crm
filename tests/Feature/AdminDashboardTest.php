<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Enums\RoleEnum;
use App\Models\User;
use App\Repositories\Contracts\AdminDashboardRepositoryInterface;
use App\Services\AdminDashboardService;
use Illuminate\Database\Eloquent\Collection as EloquentCollection;
use Illuminate\Support\Facades\Gate;
use Mockery;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;
use Tests\TestCase;

class AdminDashboardTest extends TestCase
{
    public function test_guests_are_redirected_from_admin_dashboard(): void
    {
        $this->get('/dashboard')->assertRedirect('/login');
    }

    public function test_non_admin_roles_are_blocked_from_admin_dashboard(): void
    {
        $organizer = new class extends User {
            public function hasRole($roles, ?string $guard = null): bool
            {
                return in_array(RoleEnum::Organizer->value, (array) $roles, true);
            }

            public function getRoleNames(): \Illuminate\Support\Collection
            {
                return collect([RoleEnum::Organizer->value]);
            }
        };
        $organizer->id = 55;
        $organizer->setRelation('roles', new EloquentCollection());
        $organizer->setRelation('organization', null);

        $this->actingAs($organizer)->get('/dashboard')->assertForbidden();
    }

    public function test_admin_dashboard_service_computes_rates_and_14_day_time_series(): void
    {
        $repo = $this->mockDashboardRepo();

        $service = new AdminDashboardService($repo);
        $overview = $service->getOverview();

        $this->assertSame(75, $overview['users']['verificationRate']);
        $this->assertSame(75, $overview['tournaments']['participationRequests']['approvalRate']);
        $this->assertSame(75, $overview['tournaments']['matches']['completionRate']);
        $this->assertCount(14, $overview['timeSeries']['labels']);
        $this->assertSame(5, $overview['timeSeries']['signups'][13]);
        $this->assertSame(3, $overview['timeSeries']['signups'][12]);
        $this->assertSame(2, $overview['timeSeries']['tournaments'][13]);
        $this->assertSame(7, $overview['timeSeries']['requests'][13]);
    }

    public function test_admin_can_render_redesigned_analytics_dashboard(): void
    {
        $admin = new class extends User {
            public function hasRole($roles, ?string $guard = null): bool
            {
                return false;
            }

            public function hasAnyRole(...$roles): bool
            {
                return true;
            }

            public function getRoleNames(): \Illuminate\Support\Collection
            {
                return collect([RoleEnum::SuperAdmin->value]);
            }

            public function can($abilities, $arguments = []): bool
            {
                return false;
            }
        };
        $admin->id = 1;
        $admin->name = 'Super Admin';
        $admin->email = 'admin@tournax.in';
        $admin->setRelation('roles', new EloquentCollection());

        $registrar = $this->app->make(PermissionRegistrar::class);
        $prop = new \ReflectionProperty($registrar, 'permissions');
        $prop->setAccessible(true);
        $prop->setValue($registrar, new EloquentCollection());

        Gate::before(static fn (): bool => true);
        $this->app->instance(AdminDashboardRepositoryInterface::class, $this->mockDashboardRepo());

        $this->actingAs($admin)
            ->get('/dashboard')
            ->assertOk()
            ->assertSee('Platform Data')
            ->assertSee('14-Day Activity Pipeline')
            ->assertSee('BGMI')
            ->assertSee('1,450')
            ->assertSee('84');
    }

    private function mockDashboardRepo(): AdminDashboardRepositoryInterface
    {
        $todayKey = now()->format('Y-m-d');
        $yesterdayKey = now()->subDay()->format('Y-m-d');

        $role = new Role(['name' => 'Organizer']);
        $role->permissions_count = 0;
        $role->users_count = 12;

        $repo = Mockery::mock(AdminDashboardRepositoryInterface::class);
        $repo->shouldReceive('getUserMetrics')->once()->andReturn([
            'total'              => 100,
            'verified'           => 75,
            'blocked'            => 2,
            'new7d'              => 14,
            'new30d'             => 40,
            'active24h'          => 25,
            'active7d'           => 60,
            'organizationsCount' => 12,
            'byRole'             => ['Player' => 86, 'Organizer' => 12, 'Admin' => 2],
        ]);
        $repo->shouldReceive('getTournamentAndMatchMetrics')->once()->andReturn([
            'totalTournaments'     => 16,
            'byStatus'             => ['draft' => 2, 'published' => 6, 'live' => 3, 'completed' => 5],
            'byMode'               => ['solo' => 2, 'duo' => 4, 'squad' => 10],
            'byType'               => ['battle_royale' => 14, 'knockout' => 2, 'league' => 0, 'swiss' => 0],
            'totalTeams'           => 84,
            'totalTournamentTeams' => 112,
            'totalPlayers'         => 340,
            'matches'              => ['total' => 40, 'scheduled' => 8, 'live' => 2, 'completed' => 30, 'cancelled' => 0],
            'participationRequests' => ['total' => 20, 'pending' => 4, 'approved' => 12, 'rejected' => 4],
            'gamesDistribution'    => [['id' => 1, 'name' => 'BGMI', 'isActive' => true, 'tournamentsCount' => 12]],
            'recentTournaments'    => [],
        ]);
        $repo->shouldReceive('getEditorialAndSupportMetrics')->once()->andReturn([
            'blog'    => ['total' => 6, 'published' => 6, 'draft' => 0, 'totalViews' => 1450, 'topPosts' => []],
            'support' => ['total' => 5, 'pending' => 2, 'resolved' => 3, 'ignored' => 0, 'recentPending' => []],
            'catalog' => ['totalGames' => 4, 'activeGames' => 4, 'templatesCount' => 3, 'plansCount' => 2, 'activeSubscriptions' => 1],
        ]);
        $repo->shouldReceive('getSystemTelemetry')->once()->andReturn([
            'rolesCount'       => 4,
            'permissionsCount' => 30,
            'pendingJobs'      => 3,
            'failedJobsTotal'  => 1,
            'failedJobs24h'    => 0,
            'appErrors7d'      => 0,
            'failedLogins24h'  => 1,
        ]);
        $repo->shouldReceive('getRolesWithPermissionCounts')->once()->andReturn(new EloquentCollection([$role]));
        $repo->shouldReceive('getDailyUserSignups')->once()->with(14)->andReturn([$todayKey => 5, $yesterdayKey => 3]);
        $repo->shouldReceive('getDailyTournamentCreations')->once()->with(14)->andReturn([$todayKey => 2]);
        $repo->shouldReceive('getDailyParticipationRequests')->once()->with(14)->andReturn([$todayKey => 7]);

        return $repo;
    }
}
