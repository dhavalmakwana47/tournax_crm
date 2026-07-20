<?php

declare(strict_types=1);

namespace App\DTOs;

final readonly class TeamResultDTO
{
    /**
     * @param PlayerResultDTO[] $players
     */
    public function __construct(
        public int   $teamId,
        public int   $rank,
        public int   $kills,
        public int   $bonusPoints,
        public int   $penaltyPoints,
        public int   $survivalTime,
        public array $players,
    ) {}

    public static function fromArray(array $data): self
    {
        $players = [];
        if (isset($data['players']) && is_array($data['players'])) {
            foreach ($data['players'] as $playerData) {
                $players[] = PlayerResultDTO::fromArray($playerData);
            }
        }

        return new self(
            teamId:        (int) $data['team_id'],
            rank:          (int) $data['rank'],
            kills:         (int) ($data['kills'] ?? 0),
            bonusPoints:   (int) ($data['bonus_points'] ?? 0),
            penaltyPoints: (int) ($data['penalty_points'] ?? 0),
            survivalTime:  (int) ($data['survival_time'] ?? 0),
            players:       $players,
        );
    }
}
