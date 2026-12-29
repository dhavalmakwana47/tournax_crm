<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Enums\PermissionEnum;
use App\Enums\RoleEnum;
use App\Enums\TemplateCategoryTypeEnum;
use App\Models\Template;
use App\Models\User;
use App\Repositories\Contracts\TemplateRepositoryInterface;
use Illuminate\Database\Eloquent\Collection as EloquentCollection;
use Illuminate\Support\Facades\Route;
use Mockery;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;
use Tests\TestCase;

class AdminTemplateCrudTest extends TestCase
{
    private function makeAdmin(array $permNames): User
    {
        $registrar = app(PermissionRegistrar::class);
        $perms = [];
        foreach ($permNames as $idx => $name) {
            $perms[] = ['a' => $idx + 1, 'b' => $name, 'c' => 'web', 'r' => [1]];
        }
        $registrar->getCacheStore()->put($registrar->cacheKey, [
            'alias'       => ['a' => 'id', 'b' => 'name', 'c' => 'guard_name', 'r' => 'roles'],
            'permissions' => $perms,
            'roles'       => [['a' => 1, 'b' => RoleEnum::Admin->value, 'c' => 'web']],
        ], 3600);
        $registrar->clearClassPermissions();

        $user = new User(['name' => 'Admin User', 'email' => 'admin@tournax.local']);
        $user->id = 1;
        $role = new Role(['name' => RoleEnum::Admin->value, 'guard_name' => 'web']);
        $role->id = 1;
        $user->setRelation('roles', new EloquentCollection([$role]));
        $user->setRelation('permissions', new EloquentCollection(
            array_map(static fn (string $n) => new Permission(['name' => $n, 'guard_name' => 'web']), $permNames),
        ));

        return $user;
    }

    private function makeTemplate(int $id = 31): Template
    {
        $tpl = new Template([
            'name'          => 'BGMI Winter 16-Team Leaderboard',
            'category_type' => TemplateCategoryTypeEnum::LEADERBOARD,
            'thumbnail'     => '/template_assets/slot_list_background/victory_verse_bgmi_winter_bg.jpg',
            'width'         => 1080,
            'height'        => 1350,
            'layers_count'  => 1,
            'json_data'     => ['canvasSpec' => ['width' => 1080, 'height' => 1350], 'layers' => [['id' => 'l1', 'type' => 0]]],
        ]);
        $tpl->id = $id;

        return $tpl;
    }

    public function test_admin_can_create_template_via_web_session_without_api_key(): void
    {
        $admin = $this->makeAdmin([PermissionEnum::TemplatesCreate->value]);
        $created = $this->makeTemplate(40);

        $repo = Mockery::mock(TemplateRepositoryInterface::class);
        $repo->shouldReceive('create')
            ->once()
            ->with(Mockery::on(static fn (array $a): bool =>
                $a['name'] === 'BGMI Winter 16-Team Leaderboard'
                && $a['category_type'] === 'leaderboard'
                && $a['width'] === 1080
                && $a['height'] === 1350
                && $a['layers_count'] === 1
            ))
            ->andReturn($created);
        $this->app->instance(TemplateRepositoryInterface::class, $repo);

        $this->actingAs($admin)
            ->postJson('/templates', [
                'name'          => 'BGMI Winter 16-Team Leaderboard',
                'category_type' => 'leaderboard',
                'json_data'     => ['canvasSpec' => ['width' => 1080, 'height' => 1350], 'layers' => [['id' => 'l1', 'type' => 0]]],
            ])
            ->assertCreated()
            ->assertJsonPath('success', true)
            ->assertJsonPath('data.id', '40');
    }

    public function test_admin_can_update_template_via_web_session_without_api_key(): void
    {
        $admin = $this->makeAdmin([PermissionEnum::TemplatesEdit->value]);
        $existing = $this->makeTemplate(31);
        $updated = $this->makeTemplate(31);
        $updated->name = 'Updated Winter Leaderboard';

        // Bind route model directly so no DB query is required in unit-style feature test.
        Route::bind('template', static fn () => $existing);

        $repo = Mockery::mock(TemplateRepositoryInterface::class);
        $repo->shouldReceive('update')
            ->once()
            ->with($existing, Mockery::on(static fn (array $a): bool =>
                $a['name'] === 'Updated Winter Leaderboard'
                && $a['layers_count'] === 1
            ))
            ->andReturn($updated);
        $this->app->instance(TemplateRepositoryInterface::class, $repo);

        $this->actingAs($admin)
            ->putJson('/templates/31', [
                'name'      => 'Updated Winter Leaderboard',
                'json_data' => ['canvasSpec' => ['width' => 1080, 'height' => 1350], 'layers' => [['id' => 'l1', 'type' => 0]]],
            ])
            ->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonPath('data.name', 'Updated Winter Leaderboard');
    }

    public function test_admin_can_delete_template_via_web_session_without_api_key(): void
    {
        $admin = $this->makeAdmin([PermissionEnum::TemplatesDelete->value]);
        $existing = $this->makeTemplate(31);

        Route::bind('template', static fn () => $existing);

        $repo = Mockery::mock(TemplateRepositoryInterface::class);
        $repo->shouldReceive('delete')->once()->with($existing)->andReturnTrue();
        $this->app->instance(TemplateRepositoryInterface::class, $repo);

        $this->actingAs($admin)
            ->deleteJson('/templates/31')
            ->assertOk()
            ->assertJsonPath('success', true);
    }

    public function test_admin_without_edit_permission_is_forbidden_from_updating(): void
    {
        $admin = $this->makeAdmin([PermissionEnum::TemplatesView->value]);
        $existing = $this->makeTemplate(31);
        Route::bind('template', static fn () => $existing);

        $this->actingAs($admin)
            ->putJson('/templates/31', ['name' => 'Blocked'])
            ->assertForbidden();
    }
}

