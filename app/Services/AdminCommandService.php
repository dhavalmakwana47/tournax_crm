<?php

declare(strict_types=1);

namespace App\Services;

use App\DTOs\Admin\AdminCommandResultDTO;
use App\DTOs\Admin\RunAdminCommandDTO;
use App\Enums\AdminCommandEnum;
use App\Models\User;
use Illuminate\Contracts\Console\Kernel as ConsoleKernel;
use Illuminate\Contracts\Foundation\Application;
use Illuminate\Support\Carbon;
use Psr\Log\LoggerInterface;
use Symfony\Component\Console\Output\BufferedOutput;
use Throwable;

final readonly class AdminCommandService
{
    public function __construct(
        private ConsoleKernel $artisan,
        private Application $app,
        private LoggerInterface $logger,
    ) {}

    /**
     * @return array<string, list<array<string, mixed>>>
     */
    public function availableCommands(): array
    {
        return AdminCommandEnum::groupedDefinitions();
    }

    /**
     * @return array<string, mixed>
     */
    public function cacheStatus(): array
    {
        return [
            'environment'   => (string) $this->app->environment(),
            'config_cached' => method_exists($this->app, 'configurationIsCached') && $this->app->configurationIsCached(),
            'routes_cached' => method_exists($this->app, 'routesAreCached') && $this->app->routesAreCached(),
            'events_cached' => method_exists($this->app, 'eventsAreCached') && $this->app->eventsAreCached(),
            'php_version'   => PHP_VERSION,
        ];
    }

    public function execute(RunAdminCommandDTO $dto, ?User $actor = null): AdminCommandResultDTO
    {
        $command = $dto->command;
        $buffer = new BufferedOutput();
        $startedAt = microtime(true);

        try {
            $exitCode = $this->artisan->call(
                $command->artisanCommand(),
                $command->parameters(),
                $buffer,
            );
            $rawOutput = $this->stripAnsi($buffer->fetch());
            $succeeded = $exitCode === 0;
        } catch (Throwable $exception) {
            $exitCode = 1;
            $succeeded = false;
            $partial = trim($this->stripAnsi($buffer->fetch()));
            $rawOutput = $partial !== ''
                ? $partial . "\n\n[Error] " . $exception->getMessage()
                : '[Error] ' . $exception->getMessage();

            $this->logger->error('Admin command execution threw exception', [
                'command'  => $command->value,
                'admin_id' => $actor?->id,
                'error'    => $exception->getMessage(),
            ]);
        }

        $durationMs = (int) round((microtime(true) - $startedAt) * 1000);
        $cleanOutput = trim($rawOutput) !== '' ? trim($rawOutput) : '(No console output returned.)';

        $this->logger->info('Admin command executed', [
            'command'     => $command->value,
            'cli'         => $command->cliPreview(),
            'admin_id'    => $actor?->id,
            'admin_email' => $actor?->email,
            'exit_code'   => $exitCode,
            'succeeded'   => $succeeded,
            'duration_ms' => $durationMs,
        ]);

        return new AdminCommandResultDTO(
            command:    $command,
            succeeded:  $succeeded,
            exitCode:   $exitCode,
            output:     $cleanOutput,
            durationMs: $durationMs,
            executedAt: Carbon::now()->toDateTimeString(),
        );
    }

    private function stripAnsi(string $text): string
    {
        return (string) preg_replace('/\e\[[0-9;?]*[ -\/]*[@-~]/', '', $text);
    }
}

