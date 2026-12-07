<?php

declare(strict_types=1);

namespace App\DTOs;

final readonly class AdminTournamentFilterDTO
{
    public function __construct(
        public ?string $status,
        public ?int $gameId,
    ) {}

    /**
     * @param array<string, mixed> $data
     */
    public static function fromRequest(array $data): self
    {
        $status = isset($data['status']) && $data['status'] !== '' ? (string) $data['status'] : null;
        $gameId = isset($data['game_id']) && $data['game_id'] !== '' ? (int) $data['game_id'] : null;

        return new self(
            status: $status,
            gameId: $gameId,
        );
    }
}

