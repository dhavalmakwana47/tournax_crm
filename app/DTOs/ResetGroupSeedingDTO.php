<?php

declare(strict_types=1);

namespace App\DTOs;

final readonly class ResetGroupSeedingDTO
{
    public function __construct(
        public int $groupId,
    ) {}

    /**
     * @param array<string, mixed> $data
     */
    public static function fromArray(array $data): self
    {
        return new self(
            groupId: (int) $data['group_id'],
        );
    }
}

