<?php

declare(strict_types=1);

namespace App\DTOs;

final class PermissionDTO
{
    public function __construct(
        public readonly string $name,
        public readonly string $guardName = 'web',
    ) {}

    public static function fromRequest(array $data): self
    {
        return new self(
            name: $data['name'],
            guardName: $data['guard_name'] ?? 'web',
        );
    }
}
