<?php

declare(strict_types=1);

namespace App\DTOs;

final readonly class CreatePlayerDTO
{
    public function __construct(
        public int     $teamId,
        public string  $name,
        public ?string $gameUid,
        public ?string $role,
        public ?string $country,
        public int     $addedBy,
        public ?int    $userId = null,
    ) {}

    public static function fromArray(array $data, int $teamId, int $userId): self
    {
        return new self(
            teamId:  $teamId,
            name:    $data['name'],
            gameUid: $data['game_uid'] ?? null,
            role:    $data['role'] ?? null,
            country: $data['country'] ?? null,
            addedBy: $userId,
            userId:  isset($data['user_id']) ? (int) $data['user_id'] : null,
        );
    }
}
