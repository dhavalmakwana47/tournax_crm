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
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Mockery;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;
use Tests\TestCase;

class AdminTemplateTransferTest extends TestCase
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

    private function makeSampleTemplate(int $id, string $name, TemplateCategoryTypeEnum $category): Template
    {
        $tpl = new Template([
            'name'          => $name,
            'category_type' => $category,
            'width'         => 1080,
            'height'        => 1080,
            'layers_count'  => 2,
            'json_data'     => [
                'canvasSpec' => ['width' => 1080, 'height' => 1080],
                'layers'     => [
                    ['id' => 'l1', 'type' => 0, 'text' => 'TITLE'],
                    ['id' => 'l2', 'type' => 3],
                ],
            ],
        ]);
        $tpl->id = $id;

        return $tpl;
    }

    public function test_guest_is_redirected_from_export_and_import(): void
    {
        $this->get('/templates/export')->assertRedirect('/login');
        $this->post('/templates/import')->assertRedirect('/login');
    }

    public function test_admin_without_create_permission_cannot_import(): void
    {
        $admin = $this->makeAdmin([PermissionEnum::TemplatesView->value]);

        $this->actingAs($admin)
            ->postJson('/templates/import', ['payload' => '{"layers":[]}'])
            ->assertForbidden();
    }

    public function test_admin_can_export_filtered_templates_as_json_bundle(): void
    {
        $admin = $this->makeAdmin([PermissionEnum::TemplatesView->value]);
        $lb = $this->makeSampleTemplate(2, 'Purple Anime Leaderboard', TemplateCategoryTypeEnum::LEADERBOARD);

        $repo = Mockery::mock(TemplateRepositoryInterface::class);
        $repo->shouldReceive('listForExport')
            ->once()
            ->with(TemplateCategoryTypeEnum::LEADERBOARD, [2])
            ->andReturn(new EloquentCollection([$lb]));
        $this->app->instance(TemplateRepositoryInterface::class, $repo);

        $response = $this->actingAs($admin)
            ->get('/templates/export?category_type=leaderboard&ids[]=2')
            ->assertOk()
            ->assertHeader('Content-Type', 'application/json; charset=UTF-8');

        $this->assertStringContainsString('attachment; filename="templates-selected-', (string) $response->headers->get('Content-Disposition'));

        $payload = json_decode((string) $response->getContent(), true);
        $this->assertSame(1, $payload['schema_version']);
        $this->assertCount(1, $payload['templates']);
        $this->assertSame('Purple Anime Leaderboard', $payload['templates'][0]['name']);
        $this->assertSame('leaderboard', $payload['templates'][0]['category_type']);
        $this->assertSame(2, $payload['templates'][0]['layers_count']);
    }

    public function test_admin_can_import_bundle_via_uploaded_json_file(): void
    {
        $admin = $this->makeAdmin([PermissionEnum::TemplatesCreate->value]);

        DB::shouldReceive('transaction')->once()->andReturnUsing(static fn (callable $cb) => $cb());

        $repo = Mockery::mock(TemplateRepositoryInterface::class);
        $repo->shouldReceive('findByNameAndCategory')
            ->once()
            ->with('Imported Standings', TemplateCategoryTypeEnum::LEADERBOARD)
            ->andReturnNull();
        $repo->shouldReceive('create')
            ->once()
            ->with(Mockery::on(static fn (array $attrs): bool =>
                $attrs['name'] === 'Imported Standings'
                && $attrs['category_type'] === 'leaderboard'
                && $attrs['width'] === 1080
                && $attrs['height'] === 1080
                && $attrs['layers_count'] === 1
            ))
            ->andReturn($this->makeSampleTemplate(10, 'Imported Standings', TemplateCategoryTypeEnum::LEADERBOARD));
        $this->app->instance(TemplateRepositoryInterface::class, $repo);

        $json = json_encode([
            'schema_version' => 1,
            'templates'      => [[
                'name'          => 'Imported Standings',
                'category_type' => 'leaderboard',
                'json_data'     => [
                    'canvasSpec' => ['width' => 1080, 'height' => 1080],
                    'layers'     => [['id' => 't1', 'type' => 0, 'text' => 'RANK']],
                ],
            ]],
        ]);
        $file = UploadedFile::fake()->createWithContent('standings.json', (string) $json);

        $this->actingAs($admin)
            ->postJson('/templates/import', [
                'file'           => $file,
                'duplicate_mode' => 'create_copy',
            ])
            ->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonPath('summary.created', 1)
            ->assertJsonPath('summary.updated', 0)
            ->assertJsonPath('summary.skipped', 0)
            ->assertJsonPath('summary.failed', 0);
    }

    public function test_admin_can_import_raw_flutter_canvas_json_with_defaults(): void
    {
        $admin = $this->makeAdmin([PermissionEnum::TemplatesCreate->value]);

        DB::shouldReceive('transaction')->once()->andReturnUsing(static fn (callable $cb) => $cb());

        $repo = Mockery::mock(TemplateRepositoryInterface::class);
        $repo->shouldReceive('findByNameAndCategory')
            ->once()
            ->with('Custom Slot Poster', TemplateCategoryTypeEnum::SLOT_LIST)
            ->andReturnNull();
        $repo->shouldReceive('create')
            ->once()
            ->with(Mockery::on(static fn (array $attrs): bool =>
                $attrs['name'] === 'Custom Slot Poster'
                && $attrs['category_type'] === 'slot_list'
                && $attrs['width'] === 1080
                && $attrs['height'] === 1620
                && $attrs['layers_count'] === 1
            ))
            ->andReturn($this->makeSampleTemplate(11, 'Custom Slot Poster', TemplateCategoryTypeEnum::SLOT_LIST));
        $this->app->instance(TemplateRepositoryInterface::class, $repo);

        $rawCanvas = json_encode([
            'canvasSpec' => ['width' => 1080, 'height' => 1620],
            'layers'     => [['id' => 'slot-1', 'type' => 0, 'text' => 'TEAM 01']],
        ]);

        $this->actingAs($admin)
            ->postJson('/templates/import', [
                'payload'          => $rawCanvas,
                'default_name'     => 'Custom Slot Poster',
                'default_category' => 'slot_list',
            ])
            ->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonPath('summary.created', 1);
    }

    public function test_duplicate_mode_skip_leaves_existing_template_untouched(): void
    {
        $admin = $this->makeAdmin([PermissionEnum::TemplatesCreate->value]);
        $existing = $this->makeSampleTemplate(5, 'Clash Royale LB', TemplateCategoryTypeEnum::LEADERBOARD);

        DB::shouldReceive('transaction')->once()->andReturnUsing(static fn (callable $cb) => $cb());

        $payload = json_encode([
            'name'          => 'Clash Royale LB',
            'category_type' => 'leaderboard',
            'json_data'     => ['canvasSpec' => ['width' => 1080, 'height' => 1080], 'layers' => [['id' => 'a', 'type' => 0]]],
        ]);

        $skipRepo = Mockery::mock(TemplateRepositoryInterface::class);
        $skipRepo->shouldReceive('findByNameAndCategory')->once()->andReturn($existing);
        $skipRepo->shouldNotReceive('create');
        $skipRepo->shouldNotReceive('update');
        $this->app->instance(TemplateRepositoryInterface::class, $skipRepo);

        $this->actingAs($admin)
            ->postJson('/templates/import', ['payload' => $payload, 'duplicate_mode' => 'skip'])
            ->assertOk()
            ->assertJsonPath('summary.skipped', 1);
    }

    public function test_duplicate_mode_overwrite_updates_existing_template(): void
    {
        $admin = $this->makeAdmin([PermissionEnum::TemplatesCreate->value]);
        $existing = $this->makeSampleTemplate(5, 'Clash Royale LB', TemplateCategoryTypeEnum::LEADERBOARD);

        DB::shouldReceive('transaction')->once()->andReturnUsing(static fn (callable $cb) => $cb());

        $payload = json_encode([
            'name'          => 'Clash Royale LB',
            'category_type' => 'leaderboard',
            'json_data'     => ['canvasSpec' => ['width' => 1080, 'height' => 1080], 'layers' => [['id' => 'a', 'type' => 0]]],
        ]);

        $overwriteRepo = Mockery::mock(TemplateRepositoryInterface::class);
        $overwriteRepo->shouldReceive('findByNameAndCategory')->once()->andReturn($existing);
        $overwriteRepo->shouldReceive('update')->once()->with($existing, Mockery::type('array'))->andReturn($existing);
        $this->app->instance(TemplateRepositoryInterface::class, $overwriteRepo);

        $this->actingAs($admin)
            ->postJson('/templates/import', ['payload' => $payload, 'duplicate_mode' => 'overwrite'])
            ->assertOk()
            ->assertJsonPath('summary.updated', 1);
    }

    public function test_duplicate_mode_create_copy_appends_imported_suffix(): void
    {
        $admin = $this->makeAdmin([PermissionEnum::TemplatesCreate->value]);
        $existing = $this->makeSampleTemplate(5, 'Clash Royale LB', TemplateCategoryTypeEnum::LEADERBOARD);

        DB::shouldReceive('transaction')->once()->andReturnUsing(static fn (callable $cb) => $cb());

        $payload = json_encode([
            'name'          => 'Clash Royale LB',
            'category_type' => 'leaderboard',
            'json_data'     => ['canvasSpec' => ['width' => 1080, 'height' => 1080], 'layers' => [['id' => 'a', 'type' => 0]]],
        ]);

        $copyRepo = Mockery::mock(TemplateRepositoryInterface::class);
        $copyRepo->shouldReceive('findByNameAndCategory')->once()->with('Clash Royale LB', TemplateCategoryTypeEnum::LEADERBOARD)->andReturn($existing);
        $copyRepo->shouldReceive('findByNameAndCategory')->once()->with('Clash Royale LB (Imported)', TemplateCategoryTypeEnum::LEADERBOARD)->andReturnNull();
        $copyRepo->shouldReceive('create')->once()->with(Mockery::on(static fn (array $a): bool => $a['name'] === 'Clash Royale LB (Imported)'))->andReturn($existing);
        $this->app->instance(TemplateRepositoryInterface::class, $copyRepo);

        $this->actingAs($admin)
            ->postJson('/templates/import', ['payload' => $payload, 'duplicate_mode' => 'create_copy'])
            ->assertOk()
            ->assertJsonPath('summary.created', 1);
    }

    public function test_invalid_json_and_missing_input_return_422(): void
    {
        $admin = $this->makeAdmin([PermissionEnum::TemplatesCreate->value]);

        $this->actingAs($admin)
            ->postJson('/templates/import', [])
            ->assertStatus(422)
            ->assertJsonValidationErrors(['file', 'payload']);

        $this->actingAs($admin)
            ->postJson('/templates/import', ['payload' => '{bad json'])
            ->assertStatus(422)
            ->assertJsonPath('success', false);
    }
}

