<?php

declare(strict_types=1);

namespace App\DTOs;

use App\Enums\GroupStatus;

final readonly class CreateGroupDTO
{
    public function __construct(
        public int         $roundId,
        public string      $name,
        public int         $displayOrder,
        public GroupStatus $status,
    ) {}

    public static function fromArray(array $data, int $roundId): self
    {
        return new self(
            roundId: $roundId,
            name: $data['name'],
            displayOrder: (int) ($data['display_order'] ?? 1),
            status: isset($data['status']) ? GroupStatus::tryFrom($data['status']) ?? GroupStatus::Pending : GroupStatus::Pending,
        );
    }
}
