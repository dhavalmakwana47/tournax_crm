<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Enums\PermissionEnum;
use App\Enums\RoleEnum;
use App\Enums\ScrimSeriesStatus;
use App\Models\Game;
use App\Models\ScrimSeries;
use App\Models\User;
use App\Repositories\Contracts\GameRepositoryInterface;
use App\Repositories\Contracts\ScrimRepositoryInterface;
use Illuminate\Database\Eloquent\Collection as EloquentCollection;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Mockery;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;
use Tests\TestCase;

class AdminScrimTest extends TestCase
{
    private function seedPermissionCache(array $permNames): void
    {
        $registrar = app(PermissionRegistrar::class);
        $perms = [];
        foreach ($permNames as $idx => $name) {
            $perms[] = [
                'a' => $idx + 1,
                'b' => $name,
                'c' => 'web',
                'r' => [1],
            ];
        }
        $registrar->getCacheStore()->put($registrar->cacheKey, [
            'alias'       => ['a' => 'id', 'b' => 'name', 'c' => 'guard_name', 'r' => 'roles'],
            'permissions' => $perms,
            'roles'       => [['a' => 1, 'b' => RoleEnum::Admin->value, 'c' => 'web']],
        ], 3600);
        $registrar->clearClassPermissions();
    }

    private function makeAdmin(array $permNames): User
    {
        $this->seedPermissionCache($permNames);

        $user = new User(['name' => 'Admin User', 'email' => 'admin@tournax.local']);
        $user->id = 1;
        $role = new Role(['name' => RoleEnum::Admin->value, 'guard_name' => 'web']);
        $role->id = 1;
        $user->setRelation('roles', new EloquentCollection([$role]));
        $user->setRelation('permissions', new EloquentCollection(
            array_map(static fn (string $n) => new Permission(['name' => $n, 'guard_name' => 'web']), $permNames)
        ));

        return $user;
    }

    private function sampleCounts(): array
    {
        return ['all' => 2, 'draft' => 0, 'active' => 1, 'paused' => 1, 'closed' => 0];
    }

    public function test_guest_is_redirected_to_login(): void
    {
        $this->get('/admin/scrims')->assertRedirect('/login');
    }

    public function test_admin_can_view_scrims_index_page(): void
    {
        $admin = $this->makeAdmin([
            PermissionEnum::TournamentsView->value,
            PermissionEnum::TournamentsEdit->value,
            PermissionEnum::TournamentsDelete->value,
        ]);

        $gameRepo = Mockery::mock(GameRepositoryInterface::class);
        $gameRepo->shouldReceive('all')->once()->andReturn(new EloquentCollection([
            new Game(['name' => 'BGMI']),
        ]));
        $this->app->instance(GameRepositoryInterface::class, $gameRepo);

        $scrimRepo = Mockery::mock(ScrimRepositoryInterface::class);
        $scrimRepo->shouldReceive('countAllGroupedByStatus')->once()->andReturn($this->sampleCounts());
        $this->app->instance(ScrimRepositoryInterface::class, $scrimRepo);

        $this->actingAs($admin)
            ->get('/admin/scrims')
            ->assertOk()
            ->assertSee('Scrims')
            ->assertSee('BGMI');
    }

    public function test_admin_can_update_scrim_status(): void
    {
        $admin = $this->makeAdmin([PermissionEnum::TournamentsEdit->value]);

        $series = new ScrimSeries(['name' => 'MAMBA', 'slug' => 'mamba-123', 'status' => ScrimSeriesStatus::Active->value]);
        $series->id = 1;

        $updated = new ScrimSeries(['name' => 'MAMBA', 'slug' => 'mamba-123', 'status' => ScrimSeriesStatus::Paused->value]);
        $updated->id = 1;

        $scrimRepo = Mockery::mock(ScrimRepositoryInterface::class);
        $scrimRepo->shouldReceive('findById')->once()->with(1)->andReturn($series);
        $scrimRepo->shouldReceive('updateStatus')->once()->with($series, ScrimSeriesStatus::Paused)->andReturn($updated);
        $scrimRepo->shouldReceive('countAllGroupedByStatus')->once()->andReturn($this->sampleCounts());
        $this->app->instance(ScrimRepositoryInterface::class, $scrimRepo);

        $this->actingAs($admin)
            ->patchJson('/admin/scrims/1/status', ['status' => 'paused'])
            ->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonPath('status', 'paused');
    }

    public function test_admin_can_delete_scrim_and_gets_404_when_missing(): void
    {
        $admin = $this->makeAdmin([PermissionEnum::TournamentsDelete->value]);

        $series = new ScrimSeries(['name' => 'GoHo', 'slug' => 'goho-123', 'status' => ScrimSeriesStatus::Paused->value]);
        $series->id = 2;

        $scrimRepo = Mockery::mock(ScrimRepositoryInterface::class);
        $scrimRepo->shouldReceive('findById')->once()->with(2)->andReturn($series);
        $scrimRepo->shouldReceive('delete')->once()->with($series)->andReturnTrue();
        $scrimRepo->shouldReceive('countAllGroupedByStatus')->once()->andReturn(['all' => 1, 'draft' => 0, 'active' => 1, 'paused' => 0, 'closed' => 0]);
        $scrimRepo->shouldReceive('findById')->once()->with(999)->andThrow(new ModelNotFoundException());
        $this->app->instance(ScrimRepositoryInterface::class, $scrimRepo);

        $this->actingAs($admin)
            ->deleteJson('/admin/scrims/2')
            ->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonPath('statusCounts.all', 1);

        $this->actingAs($admin)
            ->deleteJson('/admin/scrims/999')
            ->assertNotFound()
            ->assertJsonPath('success', false);
    }
}

