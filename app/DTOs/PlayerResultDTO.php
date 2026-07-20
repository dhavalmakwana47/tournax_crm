<?php

declare(strict_types=1);

namespace App\DTOs;

final readonly class PlayerResultDTO
{
    public function __construct(
        public int $playerId,
        public int $kills,
        public int $assists,
        public int $damage,
        public int $headshots,
        public int $revives,
        public int $healing,
        public int $survivalTime,
        public int $finishes,
    ) {}

    public static function fromArray(array $data): self
    {
        return new self(
            playerId:     (int) $data['player_id'],
            kills:        (int) ($data['kills'] ?? 0),
            assists:      (int) ($data['assists'] ?? 0),
            damage:       (int) ($data['damage'] ?? 0),
            headshots:    (int) ($data['headshots'] ?? 0),
            revives:      (int) ($data['revives'] ?? 0),
            healing:      (int) ($data['healing'] ?? 0),
            survivalTime: (int) ($data['survival_time'] ?? 0),
            finishes:     (int) ($data['finishes'] ?? 0),
        );
    }
}
