<?php

declare(strict_types=1);

namespace App\DTOs;

final readonly class CreateTeamDTO
{
    public function __construct(
        public string  $name,
        public ?string $shortName,
        public ?string $country,
        public int     $createdBy,
    ) {}

    public static function fromArray(array $data, int $userId): self
    {
        return new self(
            name:      $data['name'],
            shortName: $data['short_name'] ?? null,
            country:   $data['country'] ?? null,
            createdBy: $userId,
        );
    }
}
