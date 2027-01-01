<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Enums\RoleEnum;
use App\Enums\TemplateCategoryTypeEnum;
use App\Models\Template;
use App\Models\User;
use App\Repositories\Contracts\TemplateRepositoryInterface;
use App\Services\OrganizerTemplateService;
use Illuminate\Database\Eloquent\Collection as EloquentCollection;
use Mockery;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;
use Tests\TestCase;

class OrganizerTemplateTest extends TestCase
{
    private function seedRoleCache(): void
    {
        $registrar = app(PermissionRegistrar::class);
        $registrar->getCacheStore()->put($registrar->cacheKey, [
            'alias'       => ['a' => 'id', 'b' => 'name', 'c' => 'guard_name', 'r' => 'roles'],
            'permissions' => [],
            'roles'       => [
                ['a' => 1, 'b' => RoleEnum::Organizer->value, 'c' => 'web'],
                ['a' => 2, 'b' => RoleEnum::Player->value, 'c' => 'web'],
            ],
        ], 3600);
        $registrar->clearClassPermissions();
    }

    private function makeUserWithRole(RoleEnum $roleEnum, int $id = 10): User
    {
        $this->seedRoleCache();

        $user = new User(['name' => $roleEnum->value . ' User', 'email' => strtolower($roleEnum->value) . '@tournax.local']);
        $user->id = $id;
        $role = new Role(['name' => $roleEnum->value, 'guard_name' => 'web']);
        $role->id = $roleEnum === RoleEnum::Organizer ? 1 : 2;
        $user->setRelation('roles', new EloquentCollection([$role]));
        $user->setRelation('permissions', new EloquentCollection());

        return $user;
    }

    public function test_guest_is_redirected_to_login(): void
    {
        $this->get('/organizer/templates')->assertRedirect('/portal/login?role=organizer');
    }

    public function test_player_cannot_access_organizer_templates(): void
    {
        $player = $this->makeUserWithRole(RoleEnum::Player, 22);

        $this->actingAs($player)
            ->getJson('/organizer/templates')
            ->assertForbidden();
    }

    public function test_organizer_receives_templates_filtered_by_category(): void
    {
        $organizer = $this->makeUserWithRole(RoleEnum::Organizer);

        $lbTemplate = new Template([
            'name'          => 'BGMI Purple Anime Leaderboard',
            'category_type' => TemplateCategoryTypeEnum::LEADERBOARD,
            'width'         => 1080,
            'height'        => 1080,
            'layers_count'  => 110,
            'json_data'     => [
                'canvasSpec' => [
                    'width'              => 1080,
                    'height'             => 1080,
                    'backgroundImageUrl' => '/api/v1/template_assets/leaderboard_background/purple_anime_bgmi_bg.png',
                ],
                'layers' => [
                    [
                        'id'       => 'bg-1',
                        'type'     => 1,
                        'assetUrl' => '/api/v1/template_assets/leaderboard_background/purple_anime_bgmi_bg.png',
                    ],
                ],
            ],
        ]);
        $lbTemplate->id = 2;

        $repo = Mockery::mock(TemplateRepositoryInterface::class);
        $repo->shouldReceive('listByCategory')
            ->once()
            ->with(TemplateCategoryTypeEnum::LEADERBOARD)
            ->andReturn(new EloquentCollection([$lbTemplate]));
        $this->app->instance(TemplateRepositoryInterface::class, $repo);

        $response = $this->actingAs($organizer)
            ->getJson('/organizer/templates?category_type=leaderboard')
            ->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonPath('data.0.id', 2)
            ->assertJsonPath('data.0.category_type', 'leaderboard')
            ->assertJsonPath('data.0.width', 1080)
            ->assertJsonPath('data.0.height', 1080);

        $backgrounds = $response->json('backgrounds');
        $this->assertIsArray($backgrounds);
        $this->assertNotEmpty($backgrounds);
        foreach ($backgrounds as $bg) {
            $this->assertStringNotContainsString('_ui_', $bg['url']);
        }
    }

    public function test_organizer_can_fetch_slot_list_templates(): void
    {
        $organizer = $this->makeUserWithRole(RoleEnum::Organizer);

        $slotTemplate = new Template([
            'name'          => 'BGMI Purple Anime Slot List',
            'category_type' => TemplateCategoryTypeEnum::SLOT_LIST,
            'width'         => 1080,
            'height'        => 1080,
            'layers_count'  => 87,
            'json_data'     => ['canvasSpec' => ['width' => 1080, 'height' => 1080], 'layers' => []],
        ]);
        $slotTemplate->id = 3;

        $repo = Mockery::mock(TemplateRepositoryInterface::class);
        $repo->shouldReceive('listByCategory')
            ->once()
            ->with(TemplateCategoryTypeEnum::SLOT_LIST)
            ->andReturn(new EloquentCollection([$slotTemplate]));
        $this->app->instance(TemplateRepositoryInterface::class, $repo);

        $this->actingAs($organizer)
            ->getJson('/organizer/templates?category_type=slot_list')
            ->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonPath('data.0.id', 3)
            ->assertJsonPath('data.0.category_type', 'slot_list');
    }

    public function test_invalid_category_type_returns_422(): void
    {
        $organizer = $this->makeUserWithRole(RoleEnum::Organizer);

        $this->actingAs($organizer)
            ->getJson('/organizer/templates?category_type=invalid_type')
            ->assertStatus(422)
            ->assertJsonValidationErrors(['category_type']);
    }

    public function test_service_repairs_missing_purple_anime_background_in_layer_and_canvas_spec(): void
    {
        $missingUrl = '/api/v1/template_assets/leaderboard_background/purple_anime_bgmi_bg.png';

        $template = new Template([
            'name'          => 'BGMI Purple Anime Leaderboard',
            'category_type' => TemplateCategoryTypeEnum::LEADERBOARD,
            'width'         => 1080,
            'height'        => 1080,
            'layers_count'  => 1,
            'json_data'     => [
                'canvasSpec' => [
                    'width'              => 1080,
                    'height'             => 1080,
                    'backgroundImageUrl' => $missingUrl,
                ],
                'layers' => [
                    [
                        'id'       => 'bg-1',
                        'type'     => 1,
                        'assetUrl' => $missingUrl,
                    ],
                ],
            ],
        ]);
        $template->id = 2;

        $repo = Mockery::mock(TemplateRepositoryInterface::class);
        $repo->shouldReceive('listByCategory')
            ->once()
            ->with(TemplateCategoryTypeEnum::LEADERBOARD)
            ->andReturn(new EloquentCollection([$template]));

        $service = new OrganizerTemplateService($repo);
        $payload = $service->getPosterPayload('leaderboard');

        $resolvedLayerUrl = $payload['templates'][0]['json_data']['layers'][0]['assetUrl'];
        $resolvedSpecUrl = $payload['templates'][0]['json_data']['canvasSpec']['backgroundImageUrl'];

        $this->assertStringContainsString('purple_anime', $resolvedLayerUrl);
        $this->assertStringContainsString('slot_list_background/', $resolvedLayerUrl);
        $this->assertSame($resolvedLayerUrl, $resolvedSpecUrl);
    }

    public function test_service_resolves_legacy_ui_slice_url_to_ui_directory(): void
    {
        $legacyUrl = '/template_assets/slot_list_background/rondo_ui_header.png';

        $template = new Template([
            'name'          => 'Rondo Test',
            'category_type' => TemplateCategoryTypeEnum::LEADERBOARD,
            'width'         => 1920,
            'height'        => 1080,
            'layers_count'  => 1,
            'json_data'     => [
                'canvasSpec' => ['width' => 1920, 'height' => 1080],
                'layers'     => [
                    [
                        'id'       => 'hdr-1',
                        'type'     => 1,
                        'assetUrl' => $legacyUrl,
                    ],
                ],
            ],
        ]);
        $template->id = 99;

        $repo = Mockery::mock(TemplateRepositoryInterface::class);
        $repo->shouldReceive('listByCategory')
            ->once()
            ->with(TemplateCategoryTypeEnum::LEADERBOARD)
            ->andReturn(new EloquentCollection([$template]));

        $service = new OrganizerTemplateService($repo);
        $payload = $service->getPosterPayload('leaderboard');

        $this->assertSame(
            '/template_assets/ui/rondo_ui_header.png',
            $payload['templates'][0]['json_data']['layers'][0]['assetUrl'],
        );
    }

    public function test_guest_can_fetch_public_poster_templates_and_gets_422_on_invalid_category(): void
    {
        $lbTemplate = new Template([
            'name'          => 'BGMI Purple Anime Leaderboard',
            'category_type' => TemplateCategoryTypeEnum::LEADERBOARD,
            'width'         => 1080,
            'height'        => 1080,
            'layers_count'  => 110,
            'json_data'     => ['canvasSpec' => ['width' => 1080, 'height' => 1080], 'layers' => []],
        ]);
        $lbTemplate->id = 2;

        $repo = Mockery::mock(TemplateRepositoryInterface::class);
        $repo->shouldReceive('listByCategory')
            ->once()
            ->with(TemplateCategoryTypeEnum::LEADERBOARD)
            ->andReturn(new EloquentCollection([$lbTemplate]));
        $this->app->instance(TemplateRepositoryInterface::class, $repo);

        $this->getJson('/poster-templates?category_type=leaderboard')
            ->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonPath('data.0.id', 2)
            ->assertJsonPath('data.0.category_type', 'leaderboard');

        $this->getJson('/poster-templates?category_type=invalid_type')
            ->assertStatus(422)
            ->assertJsonValidationErrors(['category_type']);
    }
}
