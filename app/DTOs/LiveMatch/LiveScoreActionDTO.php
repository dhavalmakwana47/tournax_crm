<?php

declare(strict_types=1);

namespace App\DTOs\LiveMatch;

final readonly class LiveScoreActionDTO
{
    public function __construct(
        public int $matchId,
        public int $teamId,
        public string $action,
        public ?int $kills,
        public ?int $alivePlayers,
        public ?bool $isEliminated,
        public ?int $eliminatedRank,
        public ?int $bonusPoints,
        public ?int $penaltyPoints,
        public int $updatedBy,
        public ?int $knockedPlayers = null,
        public ?int $expectedVersion = null,
    ) {}

    public static function fromArray(array $data, int $matchId, int $userId): self
    {
        return new self(
            matchId:         $matchId,
            teamId:          (int) $data['team_id'],
            action:          (string) $data['action'],
            kills:           isset($data['kills']) ? (int) $data['kills'] : null,
            alivePlayers:    isset($data['alive_players']) ? (int) $data['alive_players'] : null,
            isEliminated:    isset($data['is_eliminated']) ? (bool) $data['is_eliminated'] : null,
            eliminatedRank:  array_key_exists('eliminated_rank', $data) && $data['eliminated_rank'] !== null
                ? (int) $data['eliminated_rank']
                : null,
            bonusPoints:     isset($data['bonus_points']) ? (int) $data['bonus_points'] : null,
            penaltyPoints:   isset($data['penalty_points']) ? (int) $data['penalty_points'] : null,
            updatedBy:       $userId,
            knockedPlayers:  isset($data['knocked_players']) ? (int) $data['knocked_players'] : null,
            expectedVersion: array_key_exists('expected_version', $data) && $data['expected_version'] !== null
                ? (int) $data['expected_version']
                : null,
        );
    }
}
