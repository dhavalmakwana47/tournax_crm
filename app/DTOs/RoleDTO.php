<?php

declare(strict_types=1);

namespace App\DTOs;

final class RoleDTO
{
    public function __construct(
        public readonly string $name,
        public readonly string $guardName = 'web',
        public readonly array $permissions = [],
    ) {}

    public static function fromRequest(array $data): self
    {
        return new self(
            name: $data['name'],
            guardName: $data['guard_name'] ?? 'web',
            permissions: $data['permissions'] ?? [],
        );
    }
}
