<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\DTOs\Admin\RunAdminCommandDTO;
use App\Enums\AdminCommandEnum;
use App\Enums\AdminSeederEnum;
use App\Enums\RoleEnum;
use App\Http\Requests\Admin\RunAdminCommandRequest;
use App\Models\User;
use App\Services\AdminCommandService;
use Database\Seeders\SubscriptionPlanSeeder;
use Illuminate\Contracts\Auth\Access\Gate;
use Illuminate\Contracts\Console\Kernel as ConsoleKernel;
use Illuminate\Contracts\Foundation\Application;
use Illuminate\Contracts\Process\ProcessResult;
use Illuminate\Process\Factory as ProcessFactory;
use Illuminate\Process\PendingProcess;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Validator;
use LogicException;
use Mockery;
use Psr\Log\LoggerInterface;
use Spatie\Permission\PermissionRegistrar;
use Symfony\Component\Console\Output\BufferedOutput;
use Tests\TestCase;

class AdminCommandTest extends TestCase
{
    private function fakeUserWithRole(string $role): User
    {
        $user = new class extends User {
            public string $assignedRole = '';

            public function hasRole($roles, ?string $guard = null): bool
            {
                $targets = is_string($roles) ? explode('|', $roles) : (array) $roles;

                return in_array($this->assignedRole, $targets, true);
            }

            public function hasAnyRole(...$roles): bool
            {
                $flat = is_array($roles[0] ?? null) ? $roles[0] : $roles;

                return in_array($this->assignedRole, $flat, true);
            }

            public function getRoleNames(): Collection
            {
                return collect([$this->assignedRole]);
            }
        };

        $user->assignedRole = $role;
        $user->id = 1;
        $user->name = 'Test User';
        $user->email = 'test@tournax.gg';

        return $user;
    }

    public function test_guests_are_redirected_from_admin_commands_routes(): void
    {
        $this->get('/commands')->assertRedirect('/login');
        $this->post('/commands/run', [
            'command' => AdminCommandEnum::MigrateStatus->value,
        ])->assertRedirect('/login');
    }

    public function test_non_admin_users_cannot_access_admin_commands_page(): void
    {
        $organizer = $this->fakeUserWithRole(RoleEnum::Organizer->value);

        $this->actingAs($organizer)
            ->get('/commands')
            ->assertForbidden();

        $player = $this->fakeUserWithRole(RoleEnum::Player->value);

        $this->actingAs($player)
            ->post('/commands/run', [
                'command' => AdminCommandEnum::MigrateStatus->value,
            ])
            ->assertForbidden();
    }

    public function test_run_admin_command_request_enforces_roles_and_allowlisted_enum(): void
    {
        $superAdmin = $this->fakeUserWithRole(RoleEnum::SuperAdmin->value);
        $player = $this->fakeUserWithRole(RoleEnum::Player->value);

        $adminRequest = new RunAdminCommandRequest();
        $adminRequest->setUserResolver(static fn () => $superAdmin);
        $this->assertTrue($adminRequest->authorize());

        $playerRequest = new RunAdminCommandRequest();
        $playerRequest->setUserResolver(static fn () => $player);
        $this->assertFalse($playerRequest->authorize());

        $rules = $adminRequest->rules();

        $validValidator = Validator::make(['command' => AdminCommandEnum::Migrate->value], $rules);
        $this->assertFalse($validValidator->fails());

        $invalidValidator = Validator::make(['command' => 'db:wipe'], $rules);
        $this->assertTrue($invalidValidator->fails());
        $this->assertArrayHasKey('command', $invalidValidator->errors()->toArray());
    }

    public function test_admin_command_service_executes_command_and_handles_exceptions_gracefully(): void
    {
        $kernel = Mockery::mock(ConsoleKernel::class);
        $kernel->shouldReceive('call')
            ->once()
            ->with('migrate', ['--no-interaction' => true], Mockery::type(BufferedOutput::class))
            ->andReturnUsing(static function (string $cmd, array $params, BufferedOutput $output): int {
                $output->writeln("\e[32mINFO\e[0m  Nothing to migrate.");
                return 0;
            });

        $app = Mockery::mock(Application::class);
        $logger = Mockery::mock(LoggerInterface::class);
        $logger->shouldReceive('info')->once();

        $service = new AdminCommandService($kernel, $app, $logger);
        $result = $service->execute(new RunAdminCommandDTO(AdminCommandEnum::Migrate));

        $this->assertTrue($result->succeeded);
        $this->assertSame(0, $result->exitCode);
        $this->assertSame('INFO  Nothing to migrate.', $result->output);

        $failingKernel = Mockery::mock(ConsoleKernel::class);
        $failingKernel->shouldReceive('call')
            ->once()
            ->with('optimize', ['--no-interaction' => true], Mockery::type(BufferedOutput::class))
            ->andThrow(new LogicException('Unable to prepare route [games] for serialization.'));

        $failingLogger = Mockery::mock(LoggerInterface::class);
        $failingLogger->shouldReceive('error')->once();
        $failingLogger->shouldReceive('info')->once();

        $failingService = new AdminCommandService($failingKernel, $app, $failingLogger);
        $failedResult = $failingService->execute(new RunAdminCommandDTO(AdminCommandEnum::Optimize));

        $this->assertFalse($failedResult->succeeded);
        $this->assertSame(1, $failedResult->exitCode);
        $this->assertStringContainsString('Unable to prepare route [games] for serialization.', $failedResult->output);
    }

    public function test_authenticated_super_admin_can_view_and_execute_commands_page(): void
    {
        $admin = $this->fakeUserWithRole(RoleEnum::SuperAdmin->value);

        // Prevent sidebar @can directives from querying SQLite permissions table in CLI tests
        $registrar = Mockery::mock(PermissionRegistrar::class);
        $registrar->shouldReceive('getPermissions')->andReturn(collect());
        $registrar->shouldReceive('forgetCachedPermissions')->andReturn(true);
        $this->app->instance(PermissionRegistrar::class, $registrar);

        $gate = Mockery::mock(Gate::class);
        $gate->shouldReceive('allows')->andReturn(false);
        $gate->shouldReceive('check')->andReturn(false);
        $gate->shouldReceive('any')->andReturn(false);
        $gate->shouldReceive('forUser')->andReturnSelf();
        $gate->shouldReceive('authorize')->andReturn(true);
        $this->app->instance(Gate::class, $gate);

        $kernel = Mockery::mock(ConsoleKernel::class);
        $kernel->shouldReceive('call')
            ->once()
            ->with('migrate:status', ['--no-interaction' => true], Mockery::type(BufferedOutput::class))
            ->andReturnUsing(static function (string $cmd, array $params, BufferedOutput $output): int {
                $output->writeln('Ran   | 2026_12_01_120000_create_organizations_table');
                return 0;
            });

        $this->app->instance(ConsoleKernel::class, $kernel);

        $this->actingAs($admin)
            ->get('/commands')
            ->assertOk()
            ->assertSee('System Commands')
            ->assertSee('Commands')
            ->assertSee('Run Database Migrations')
            ->assertSee('Run Database Seeder')
            ->assertSee('SubscriptionPlanSeeder')
            ->assertSee('Optimize Application')
            ->assertSee('Clear Optimization &amp; Caches', false)
            ->assertSee('Composer Install')
            ->assertSee('Composer Update');

        $this->actingAs($admin)
            ->post('/commands/run', [
                'command' => AdminCommandEnum::MigrateStatus->value,
            ])
            ->assertRedirect(route('commands.index'))
            ->assertSessionHas('success')
            ->assertSessionHas('command_result');
    }

    public function test_admin_command_service_executes_whitelisted_composer_commands(): void
    {
        $validInstall = Validator::make(
            ['command' => AdminCommandEnum::ComposerInstall->value],
            (new RunAdminCommandRequest())->rules(),
        );
        $validUpdate = Validator::make(
            ['command' => AdminCommandEnum::ComposerUpdate->value],
            (new RunAdminCommandRequest())->rules(),
        );
        $this->assertFalse($validInstall->fails());
        $this->assertFalse($validUpdate->fails());

        $processResult = Mockery::mock(ProcessResult::class);
        $processResult->shouldReceive('output')->once()->andReturn('Installing dependencies from lock file');
        $processResult->shouldReceive('errorOutput')->once()->andReturn("\e[32mGenerating optimized autoload files\e[0m");
        $processResult->shouldReceive('exitCode')->once()->andReturn(0);

        $pendingProcess = Mockery::mock(PendingProcess::class);
        $pendingProcess->shouldReceive('timeout')->once()->with(300)->andReturnSelf();
        $pendingProcess->shouldReceive('env')->once()->withArgs(function (array $env): bool {
            return isset($env['COMPOSER_HOME'], $env['COMPOSER_ALLOW_SUPERUSER'], $env['COMPOSER_NO_INTERACTION']);
        })->andReturnSelf();
        $pendingProcess->shouldReceive('run')
            ->once()
            ->with(['composer', 'install', '--no-interaction', '--optimize-autoloader'])
            ->andReturn($processResult);

        $processFactory = Mockery::mock(ProcessFactory::class);
        $processFactory->shouldReceive('path')->once()->with(base_path())->andReturn($pendingProcess);

        $logger = Mockery::mock(LoggerInterface::class);
        $logger->shouldReceive('info')->once();

        $service = new AdminCommandService(
            Mockery::mock(ConsoleKernel::class),
            $this->app,
            $logger,
            $processFactory,
        );

        $result = $service->execute(new RunAdminCommandDTO(AdminCommandEnum::ComposerInstall));

        $this->assertTrue($result->succeeded);
        $this->assertSame(0, $result->exitCode);
        $this->assertStringContainsString('Installing dependencies from lock file', $result->output);
        $this->assertStringContainsString('Generating optimized autoload files', $result->output);
    }

    public function test_admin_can_execute_whitelisted_seeder_classes_and_rejects_arbitrary_seeders(): void
    {
        $rules = (new RunAdminCommandRequest())->rules();

        $missingSeeder = Validator::make([
            'command' => AdminCommandEnum::DbSeed->value,
        ], $rules);
        $this->assertTrue($missingSeeder->fails());
        $this->assertArrayHasKey('seeder_class', $missingSeeder->errors()->toArray());

        $arbitrarySeeder = Validator::make([
            'command'      => AdminCommandEnum::DbSeed->value,
            'seeder_class' => 'ArbitraryEvilSeeder',
        ], $rules);
        $this->assertTrue($arbitrarySeeder->fails());
        $this->assertArrayHasKey('seeder_class', $arbitrarySeeder->errors()->toArray());

        $validSeeder = Validator::make([
            'command'      => AdminCommandEnum::DbSeed->value,
            'seeder_class' => AdminSeederEnum::SubscriptionPlanSeeder->value,
        ], $rules);
        $this->assertFalse($validSeeder->fails());

        $kernel = Mockery::mock(ConsoleKernel::class);
        $kernel->shouldReceive('call')
            ->once()
            ->with(
                'db:seed',
                [
                    '--class'          => SubscriptionPlanSeeder::class,
                    '--force'          => true,
                    '--no-interaction' => true,
                ],
                Mockery::type(BufferedOutput::class),
            )
            ->andReturnUsing(static function (string $cmd, array $params, BufferedOutput $output): int {
                $output->writeln('INFO  Seeding database.');
                return 0;
            });

        $logger = Mockery::mock(LoggerInterface::class);
        $logger->shouldReceive('info')->once();

        $service = new AdminCommandService(
            $kernel,
            Mockery::mock(Application::class),
            $logger,
        );

        $dto = RunAdminCommandDTO::fromArray([
            'command'      => AdminCommandEnum::DbSeed->value,
            'seeder_class' => AdminSeederEnum::SubscriptionPlanSeeder->value,
        ]);

        $result = $service->execute($dto);

        $this->assertTrue($result->succeeded);
        $this->assertSame(0, $result->exitCode);
        $this->assertSame(
            'php artisan db:seed --class=' . SubscriptionPlanSeeder::class . ' --force',
            $result->toArray()['cli'],
        );
        $this->assertStringContainsString('Seeding database.', $result->output);
    }

    public function test_subscription_feature_views_use_web_routes_with_csrf_token(): void
    {
        foreach (['index', 'create', 'edit'] as $view) {
            $contents = file_get_contents(resource_path("views/subscription-features/{$view}.blade.php"));
            $this->assertIsString($contents);
            $this->assertStringNotContainsString('/api/v1/subscription-features', $contents);
            $this->assertStringContainsString('/subscription-features', $contents);
            $this->assertStringContainsString('X-CSRF-TOKEN', $contents);
        }
    }
}
