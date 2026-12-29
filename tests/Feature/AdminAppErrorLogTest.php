<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\DTOs\Admin\AppErrorLogFilterDTO;
use App\Enums\RoleEnum;
use App\Models\AppErrorLog;
use App\Models\User;
use App\Repositories\Contracts\AppErrorLogRepositoryInterface;
use Illuminate\Database\Eloquent\Collection as EloquentCollection;
use Mockery;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class AdminAppErrorLogTest extends TestCase
{
    private function makeUserWithRole(string $roleName, int $id = 1): User
    {
        $user = new User(['name' => 'Test User', 'email' => 'test@tournax.local']);
        $user->id = $id;
        $role = new Role(['name' => $roleName, 'guard_name' => 'web']);
        $user->setRelation('roles', new EloquentCollection([$role]));
        $user->setRelation('permissions', new EloquentCollection([]));

        return $user;
    }

    private function sampleMetrics(): array
    {
        return [
            'total'     => 12,
            'today'     => 3,
            'last7Days' => 9,
            'platforms' => ['android', 'ios'],
            'versions'  => ['2.1.0', '2.0.0'],
        ];
    }

    public function test_guest_is_redirected_to_login(): void
    {
        $this->get('/admin/app-logs')->assertRedirect('/login');
    }

    public function test_non_admin_organizer_cannot_access_app_logs(): void
    {
        $organizer = $this->makeUserWithRole(RoleEnum::Organizer->value, 22);

        $response = $this->actingAs($organizer)->get('/admin/app-logs');
        $this->assertTrue(in_array($response->getStatusCode(), [302, 403], true));
    }

    public function test_admin_can_view_app_logs_index_page(): void
    {
        $registrar = app(\Spatie\Permission\PermissionRegistrar::class);
        $registrar->getCacheStore()->put($registrar->cacheKey, [
            'alias' => ['a' => 'id', 'b' => 'name', 'c' => 'guard_name', 'r' => 'roles'],
            'permissions' => [],
            'roles' => [],
        ], 3600);
        $registrar->clearClassPermissions();
        $admin = $this->makeUserWithRole(RoleEnum::SuperAdmin->value, 1);

        $repo = Mockery::mock(AppErrorLogRepositoryInterface::class);
        $repo->shouldReceive('getOverviewMetrics')->once()->andReturn($this->sampleMetrics());
        $this->app->instance(AppErrorLogRepositoryInterface::class, $repo);

        $this->actingAs($admin)
            ->get('/admin/app-logs')
            ->assertOk()
            ->assertSee('Mobile App Error Logs')
            ->assertSee('android')
            ->assertSee('2.1.0');
    }

    public function test_admin_can_show_single_log_and_gets_404_when_missing(): void
    {
        $admin = $this->makeUserWithRole(RoleEnum::Admin->value, 2);

        $log = new AppErrorLog([
            'user_id'       => 9,
            'user_email'    => 'player@example.com',
            'error_message' => 'Null check operator used on a null value',
            'stack_trace'   => '#0 MatchScreen.build (match.dart:42)',
            'platform'      => 'android',
            'app_version'   => '2.1.0',
            'device'        => 'Pixel 8',
            'url_or_route'  => '/matches/15',
        ]);
        $log->id = 55;
        $log->setRelation('user', null);

        $repo = Mockery::mock(AppErrorLogRepositoryInterface::class);
        $repo->shouldReceive('findById')->once()->with(55)->andReturn($log);
        $repo->shouldReceive('findById')->once()->with(999)->andReturnNull();
        $this->app->instance(AppErrorLogRepositoryInterface::class, $repo);

        $this->actingAs($admin)
            ->getJson('/admin/app-logs/55')
            ->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonPath('data.id', 55)
            ->assertJsonPath('data.platform', 'android')
            ->assertJsonPath('data.stack_trace', '#0 MatchScreen.build (match.dart:42)');

        $this->actingAs($admin)
            ->getJson('/admin/app-logs/999')
            ->assertNotFound()
            ->assertJsonPath('success', false);
    }

    public function test_admin_can_delete_single_bulk_and_clear_logs(): void
    {
        $admin = $this->makeUserWithRole(RoleEnum::SuperAdmin->value, 1);

        $log = new AppErrorLog(['error_message' => 'Crash']);
        $log->id = 12;

        $repo = Mockery::mock(AppErrorLogRepositoryInterface::class);
        $repo->shouldReceive('findById')->once()->with(12)->andReturn($log);
        $repo->shouldReceive('delete')->once()->with($log)->andReturnTrue();
        $repo->shouldReceive('deleteMany')->once()->with([1, 2, 3])->andReturn(3);
        $repo->shouldReceive('clearByFilters')
            ->once()
            ->with(Mockery::on(static fn ($f): bool => $f instanceof AppErrorLogFilterDTO && $f->platform === 'android'))
            ->andReturn(5);
        $repo->shouldReceive('getOverviewMetrics')->times(3)->andReturn($this->sampleMetrics());
        $this->app->instance(AppErrorLogRepositoryInterface::class, $repo);

        $this->actingAs($admin)
            ->deleteJson('/admin/app-logs/12')
            ->assertOk()
            ->assertJsonPath('success', true);

        $this->actingAs($admin)
            ->postJson('/admin/app-logs/bulk-delete', ['ids' => [1, 2, 3, 2]])
            ->assertOk()
            ->assertJsonPath('deleted', 3);

        $this->actingAs($admin)
            ->postJson('/admin/app-logs/bulk-delete', ['ids' => []])
            ->assertStatus(422);

        $this->actingAs($admin)
            ->deleteJson('/admin/app-logs?platform=android')
            ->assertOk()
            ->assertJsonPath('deleted', 5);
    }
}
