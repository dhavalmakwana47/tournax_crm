<?php

declare(strict_types=1);

namespace App\DTOs\Admin;

final readonly class AdminScrimFilterDTO
{
    public function __construct(
        public ?string $status = null,
        public ?int $gameId = null,
    ) {}

    /**
     * @param array<string, mixed> $data
     */
    public static function fromRequest(array $data): self
    {
        $status = isset($data['status']) && is_string($data['status']) ? trim($data['status']) : '';
        $gameId = isset($data['game_id']) && $data['game_id'] !== '' ? (int) $data['game_id'] : null;

        return new self(
            status: $status !== '' ? $status : null,
            gameId: $gameId !== null && $gameId > 0 ? $gameId : null,
        );
    }
}

