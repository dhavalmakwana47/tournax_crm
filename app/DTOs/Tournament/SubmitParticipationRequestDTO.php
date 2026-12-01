<?php

declare(strict_types=1);

namespace App\DTOs\Tournament;

final readonly class SubmitParticipationRequestDTO
{
    /**
     * @param list<ParticipationPlayerInputDTO> $players
     */
    public function __construct(
        public string $teamName,
        public ?string $shortName,
        public ?string $country,
        public string $captainName,
        public string $captainEmail,
        public ?string $captainPhone,
        public array $players,
        public ?int $userId = null,
    ) {}

    public static function fromArray(array $data, ?int $userId = null): self
    {
        $shortName = isset($data['short_name']) ? strtoupper(trim((string) $data['short_name'])) : '';
        $country = isset($data['country']) ? strtoupper(trim((string) $data['country'])) : '';
        $phone = isset($data['captain_phone']) ? trim((string) $data['captain_phone']) : '';

        $players = [];
        foreach (array_values((array) ($data['players'] ?? [])) as $row) {
            if (! is_array($row)) {
                continue;
            }
            $players[] = ParticipationPlayerInputDTO::fromArray($row);
        }

        return new self(
            teamName:     trim((string) $data['team_name']),
            shortName:    $shortName !== '' ? $shortName : null,
            country:      $country !== '' ? $country : null,
            captainName:  trim((string) $data['captain_name']),
            captainEmail: strtolower(trim((string) $data['captain_email'])),
            captainPhone: $phone !== '' ? $phone : null,
            players:      $players,
            userId:       $userId,
        );
    }
}

