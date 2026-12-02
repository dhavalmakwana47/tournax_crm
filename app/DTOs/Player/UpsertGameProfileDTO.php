<?php

declare(strict_types=1);

namespace App\DTOs\Player;

final readonly class UpsertGameProfileDTO
{
    public function __construct(
        public int $gameId,
        public string $inGameName,
        public string $gameUid,
        public ?string $preferredRole,
    ) {}

    /**
     * @param  array<string, mixed>  $validated
     */
    public static function fromArray(array $validated): self
    {
        $role = trim((string) ($validated['preferred_role'] ?? ''));

        return new self(
            gameId: (int) $validated['game_id'],
            inGameName: trim((string) $validated['in_game_name']),
            gameUid: trim((string) $validated['game_uid']),
            preferredRole: $role !== '' ? $role : null,
        );
    }

    /**
     * @return array<string, mixed>
     */
    public function toAttributes(): array
    {
        return [
            'in_game_name'   => $this->inGameName,
            'game_uid'       => $this->gameUid,
            'preferred_role' => $this->preferredRole,
        ];
    }
}

