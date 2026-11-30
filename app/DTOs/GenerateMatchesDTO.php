<?php

declare(strict_types=1);

namespace App\DTOs;

use DateTimeImmutable;
use DateTimeInterface;

final readonly class GenerateMatchesDTO
{
    /**
     * @param array<int, string> $maps
     */
    public function __construct(
        public ?int $groupId,
        public ?int $roundId,
        public int $count,
        public array $maps,
        public ?DateTimeInterface $startAt,
        public int $intervalMinutes,
    ) {}

    public static function fromArray(array $data): self
    {
        $maps = array_values(array_filter(
            array_map(fn ($map) => trim((string) $map), $data['maps'] ?? ['Erangel']),
            fn (string $map) => $map !== ''
        ));

        return new self(
            groupId: isset($data['group_id']) ? (int) $data['group_id'] : null,
            roundId: isset($data['round_id']) ? (int) $data['round_id'] : null,
            count: (int) $data['count'],
            maps: $maps !== [] ? $maps : ['Erangel'],
            startAt: ! empty($data['start_at']) ? new DateTimeImmutable((string) $data['start_at']) : null,
            intervalMinutes: max(5, (int) ($data['interval_minutes'] ?? 45)),
        );
    }
}

