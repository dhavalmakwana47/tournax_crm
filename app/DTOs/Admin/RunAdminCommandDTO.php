<?php

declare(strict_types=1);

namespace App\DTOs\Admin;

use App\Enums\AdminCommandEnum;

final readonly class RunAdminCommandDTO
{
    public function __construct(
        public AdminCommandEnum $command,
    ) {}

    public static function fromArray(array $data): self
    {
        return new self(
            command: AdminCommandEnum::from((string) $data['command']),
        );
    }
}

