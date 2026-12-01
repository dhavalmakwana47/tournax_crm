<?php

declare(strict_types=1);

namespace App\DTOs\Tournament;

use App\Enums\PlayerRole;

final readonly class ParticipationPlayerInputDTO
{
    public function __construct(
        public string $name,
        public ?string $gameUid,
        public string $role,
        public ?string $country,
    ) {}

    public static function fromArray(array $data): self
    {
        $role = trim((string) ($data['role'] ?? PlayerRole::Fragger->value));
        $validRole = PlayerRole::tryFrom($role)?->value ?? PlayerRole::Fragger->value;

        $gameUid = isset($data['game_uid']) ? trim((string) $data['game_uid']) : '';
        $country = isset($data['country']) ? strtoupper(trim((string) $data['country'])) : '';

        return new self(
            name:    trim((string) ($data['name'] ?? '')),
            gameUid: $gameUid !== '' ? $gameUid : null,
            role:    $validRole,
            country: $country !== '' ? $country : null,
        );
    }

    /**
     * @return array<string, mixed>
     */
    public function toArray(): array
    {
        return [
            'name'     => $this->name,
            'game_uid' => $this->gameUid,
            'role'     => $this->role,
            'country'  => $this->country,
        ];
    }
}

