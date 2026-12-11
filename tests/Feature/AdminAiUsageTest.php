<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\DTOs\Ocr\LogOcrUsageDTO;
use App\Enums\AiFeature;
use App\Enums\OcrDriver;
use App\Enums\OcrUsageStatus;
use App\Enums\RoleEnum;
use App\Exceptions\MatchException;
use App\Models\OcrUsageLog;
use App\Models\User;
use App\Repositories\Contracts\AppSettingRepositoryInterface;
use App\Repositories\Contracts\OcrUsageRepositoryInterface;
use App\Services\Admin\AiUsageService;
use Illuminate\Database\Eloquent\Collection as EloquentCollection;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Gate;
use Mockery;
use ReflectionProperty;
use Spatie\Permission\PermissionRegistrar;
use Tests\TestCase;

class AdminAiUsageTest extends TestCase
{
    private function fakeUser(RoleEnum $role, int $id = 1): User
    {
        $user = new class extends User {
            public string $testRoleValue = '';

            public function hasRole($roles, ?string $guard = null): bool
            {
                return in_array($this->testRoleValue, (array) $roles, true);
            }

            public function hasAnyRole(...$roles): bool
            {
                $flat = collect($roles)->flatten()->all();

                return in_array($this->testRoleValue, $flat, true);
            }

            public function getRoleNames(): Collection
            {
                return collect([$this->testRoleValue]);
            }

            public function can($abilities, $arguments = []): bool
            {
                return $this->testRoleValue === RoleEnum::Admin->value;
            }
        };

        $user->testRoleValue = $role->value;
        $user->id            = $id;
        $user->name          = 'Test ' . $role->value;
        $user->email         = $role->value . '@tournax.gg';

        return $user;
    }

    public function test_guests_and_non_admins_cannot_access_ai_usage_routes(): void
    {
        $this->get('/admin/ai-usage')->assertRedirect(route('login'));
        $this->put('/admin/ai-usage/settings', [])->assertRedirect(route('login'));

        $organizer = $this->fakeUser(RoleEnum::Organizer, 20);
        $this->actingAs($organizer)->get('/admin/ai-usage')->assertStatus(403);
    }

    public function test_admin_can_view_ai_usage_dashboard_and_update_limits(): void
    {
        $admin = $this->fakeUser(RoleEnum::Admin, 1);
        $admin->setRelation('roles', new EloquentCollection());

        $registrar = $this->app->make(PermissionRegistrar::class);
        $prop      = new ReflectionProperty($registrar, 'permissions');
        $prop->setAccessible(true);
        $prop->setValue($registrar, new EloquentCollection());
        Gate::before(static fn (): bool => true);

        $usageRepo = Mockery::mock(OcrUsageRepositoryInterface::class);
        $usageRepo->shouldReceive('getSummaryMetrics')->once()->andReturn([
            'today_requests'          => 4,
            'month_requests'          => 18,
            'today_images'            => 7,
            'month_images'            => 35,
            'today_tokens'            => 1500,
            'month_prompt_tokens'     => 6000,
            'month_candidates_tokens' => 1400,
            'month_tokens'            => 7400,
            'month_errors'            => 1,
            'tesseract_month'         => 12,
        ]);
        $usageRepo->shouldReceive('getTopOrganizersThisMonth')->once()->andReturn(new EloquentCollection());
        $this->app->instance(OcrUsageRepositoryInterface::class, $usageRepo);

        $settingRepo = Mockery::mock(AppSettingRepositoryInterface::class);
        $settingRepo->shouldReceive('getValue')->andReturnUsing(static fn (string $k, ?string $default = null): ?string => $default);
        $settingRepo->shouldReceive('setValue')->times(6);
        $this->app->instance(AppSettingRepositoryInterface::class, $settingRepo);

        $this->actingAs($admin)
            ->get('/admin/ai-usage')
            ->assertOk()
            ->assertSee('AI OCR Usage', false)
            ->assertSee('Tournament Setup Copilot', false)
            ->assertSee('7,400', false);

        $this->actingAs($admin)
            ->put('/admin/ai-usage/settings', [
                'gemini_enabled' => '1',
                'tournament_copilot_enabled' => '1',
                'daily_global_limit' => 150,
                'monthly_global_limit' => 3000,
                'daily_per_organizer_limit' => 25,
                'monthly_token_limit' => 5000000,
            ])
            ->assertRedirect();
    }

    public function test_ai_usage_service_enforces_daily_and_toggle_limits(): void
    {
        $usageRepo = Mockery::mock(OcrUsageRepositoryInterface::class);
        $usageRepo->shouldReceive('countSuccessfulRequestsSince')->once()->andReturn(10);

        $settingRepo = Mockery::mock(AppSettingRepositoryInterface::class);
        $settingRepo->shouldReceive('getValue')->andReturnUsing(static function (string $key, ?string $default = null): ?string {
            return match ($key) {
                AiUsageService::KEY_GEMINI_ENABLED => '1',
                AiUsageService::KEY_DAILY_LIMIT    => '10',
                default                            => $default,
            };
        });

        $service = new AiUsageService($usageRepo, $settingRepo);

        $this->expectException(MatchException::class);
        $this->expectExceptionMessage('Daily AI OCR limit (10 scans/day) reached');
        $service->ensureGeminiAllowed(organizerId: 5);
    }

    public function test_ai_usage_service_blocks_when_admin_disables_gemini(): void
    {
        $usageRepo   = Mockery::mock(OcrUsageRepositoryInterface::class);
        $settingRepo = Mockery::mock(AppSettingRepositoryInterface::class);
        $settingRepo->shouldReceive('getValue')->andReturnUsing(static function (string $key, ?string $default = null): ?string {
            return $key === AiUsageService::KEY_GEMINI_ENABLED ? '0' : $default;
        });

        $service = new AiUsageService($usageRepo, $settingRepo);

        $this->expectException(MatchException::class);
        $this->expectExceptionMessage('currently disabled by Admin');
        $service->ensureGeminiAllowed(organizerId: 5);
    }

    public function test_tournament_copilot_can_be_disabled_independently_of_ocr(): void
    {
        $usageRepo = Mockery::mock(OcrUsageRepositoryInterface::class);
        $settingRepo = Mockery::mock(AppSettingRepositoryInterface::class);
        $settingRepo->shouldReceive('getValue')->andReturnUsing(static function (string $key, ?string $default = null): ?string {
            return match ($key) {
                AiUsageService::KEY_GEMINI_ENABLED => '1',
                AiUsageService::KEY_TOURNAMENT_COPILOT_ENABLED => '0',
                default => $default,
            };
        });

        $service = new AiUsageService($usageRepo, $settingRepo);

        $this->assertFalse($service->isTournamentCopilotEnabled());
        $service->ensureFeatureEnabled(AiFeature::Ocr);

        $this->expectException(MatchException::class);
        $this->expectExceptionMessage('Tournament Setup Copilot is currently disabled by Admin');
        $service->ensureFeatureEnabled(AiFeature::TournamentCopilot);
    }

    public function test_ai_usage_service_records_scan_tokens(): void
    {
        $dto = new LogOcrUsageDTO(
            userId: 10,
            matchId: 88,
            driver: OcrDriver::Gemini,
            model: 'gemini-3.5-flash-lite',
            imagesCount: 2,
            promptTokens: 600,
            candidatesTokens: 120,
            totalTokens: 720,
            status: OcrUsageStatus::Success,
            durationMs: 1450,
        );

        $expected = new OcrUsageLog(['total_tokens' => 720]);
        $usageRepo = Mockery::mock(OcrUsageRepositoryInterface::class);
        $usageRepo->shouldReceive('create')->once()->with($dto)->andReturn($expected);

        $settingRepo = Mockery::mock(AppSettingRepositoryInterface::class);
        $service     = new AiUsageService($usageRepo, $settingRepo);

        $saved = $service->recordScan($dto);
        $this->assertSame(720, $saved->total_tokens);
    }
}
