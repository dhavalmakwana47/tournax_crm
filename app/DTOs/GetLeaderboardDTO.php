<?php

declare(strict_types=1);

namespace App\DTOs;

final readonly class GetLeaderboardDTO
{
    public function __construct(
        public int $id,
    ) {}

    public static function fromArray(array $data, string $key = 'id'): self
    {
        return new self(
            id: (int) $data[$key],
        );
    }
}
