<?php

declare(strict_types=1);

namespace App\DTOs;

final readonly class BulkAssignGroupTeamsDTO
{
    /**
     * @param array<int> $teamIds
     */
    public function __construct(
        public int $groupId,
        public array $teamIds,
    ) {}

    public static function fromArray(array $data): self
    {
        return new self(
            groupId: (int) $data['group_id'],
            teamIds: array_values(array_unique(array_map('intval', $data['team_ids']))),
        );
    }
}

