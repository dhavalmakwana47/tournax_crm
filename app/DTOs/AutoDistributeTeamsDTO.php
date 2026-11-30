<?php

declare(strict_types=1);

namespace App\DTOs;

final readonly class AutoDistributeTeamsDTO
{
    public function __construct(
        public int $roundId,
        public bool $shuffle = false,
    ) {}

    public static function fromArray(array $data): self
    {
        return new self(
            roundId: (int) $data['round_id'],
            shuffle: (bool) ($data['shuffle'] ?? false),
        );
    }
}

