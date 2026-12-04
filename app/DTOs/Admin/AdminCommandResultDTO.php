<?php

declare(strict_types=1);

namespace App\DTOs\Admin;

use App\Enums\AdminCommandEnum;

final readonly class AdminCommandResultDTO
{
    public function __construct(
        public AdminCommandEnum $command,
        public bool $succeeded,
        public int $exitCode,
        public string $output,
        public int $durationMs,
        public string $executedAt,
        public ?string $cliOverride = null,
    ) {}

    /**
     * @return array<string, mixed>
     */
    public function toArray(): array
    {
        return [
            'command'     => $this->command->value,
            'label'       => $this->command->label(),
            'cli'         => $this->cliOverride ?? $this->command->cliPreview(),
            'succeeded'   => $this->succeeded,
            'exit_code'   => $this->exitCode,
            'output'      => $this->output,
            'duration_ms' => $this->durationMs,
            'executed_at' => $this->executedAt,
        ];
    }
}

