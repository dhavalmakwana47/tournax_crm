<?php

declare(strict_types=1);

namespace App\DTOs\Admin;

use App\Enums\AdminCommandEnum;
use App\Enums\AdminSeederEnum;

final readonly class RunAdminCommandDTO
{
    public function __construct(
        public AdminCommandEnum $command,
        public ?AdminSeederEnum $seeder = null,
    ) {}

    public static function fromArray(array $data): self
    {
        $seederValue = isset($data['seeder_class']) && is_string($data['seeder_class']) && $data['seeder_class'] !== ''
            ? AdminSeederEnum::from($data['seeder_class'])
            : null;

        return new self(
            command: AdminCommandEnum::from((string) $data['command']),
            seeder:  $seederValue,
        );
    }
}

