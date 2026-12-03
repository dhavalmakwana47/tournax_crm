<?php

declare(strict_types=1);

namespace App\DTOs\Player;

final readonly class SaveSquadPresetDTO
{
    /**
     * @param  array<int, array{user_id: ?int, name: string, game_uid: string, role: string, country: ?string, sort_order: int}>  $players
     */
    public function __construct(
        public string $name,
        public ?string $shortName,
        public ?string $country,
        public ?string $captainName,
        public ?string $captainEmail,
        public ?string $captainPhone,
        public ?int $gameId,
        public array $players,
        public bool $isDefault,
    ) {}

    /**
     * @param  array<string, mixed>  $validated
     */
    public static function fromArray(array $validated): self
    {
        $players = [];
        $sortOrder = 0;

        foreach ((array) ($validated['players'] ?? []) as $row) {
            if (! is_array($row)) {
                continue;
            }

            $country = trim((string) ($row['country'] ?? ''));
            $rawUserId = $row['user_id'] ?? null;
            $userId = $rawUserId !== null && $rawUserId !== '' ? (int) $rawUserId : null;

            $players[] = [
                'user_id'    => $userId,
                'name'       => trim((string) $row['name']),
                'game_uid'   => trim((string) $row['game_uid']),
                'role'       => trim((string) $row['role']),
                'country'    => $country !== '' ? strtoupper($country) : null,
                'sort_order' => $sortOrder++,
            ];
        }

        $shortName = trim((string) ($validated['short_name'] ?? ''));
        $country = trim((string) ($validated['country'] ?? ''));
        $captainName = trim((string) ($validated['captain_name'] ?? ''));
        $captainEmail = trim((string) ($validated['captain_email'] ?? ''));
        $captainPhone = trim((string) ($validated['captain_phone'] ?? ''));
        $gameId = $validated['game_id'] ?? null;

        return new self(
            name: trim((string) $validated['name']),
            shortName: $shortName !== '' ? strtoupper($shortName) : null,
            country: $country !== '' ? strtoupper($country) : null,
            captainName: $captainName !== '' ? $captainName : null,
            captainEmail: $captainEmail !== '' ? $captainEmail : null,
            captainPhone: $captainPhone !== '' ? $captainPhone : null,
            gameId: $gameId !== null && $gameId !== '' ? (int) $gameId : null,
            players: $players,
            isDefault: (bool) ($validated['is_default'] ?? false),
        );
    }

    /**
     * Attributes persisted directly on the player_squad_presets table.
     *
     * @return array<string, mixed>
     */
    public function toArray(): array
    {
        return [
            'name'          => $this->name,
            'short_name'    => $this->shortName,
            'country'       => $this->country,
            'captain_name'  => $this->captainName,
            'captain_email' => $this->captainEmail,
            'captain_phone' => $this->captainPhone,
            'game_id'       => $this->gameId,
            'is_default'    => $this->isDefault,
        ];
    }
}
