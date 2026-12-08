<?php

declare(strict_types=1);

namespace App\DTOs;

final readonly class ImportedTeamPlayerRowDTO
{
    public function __construct(
        public int $rowNumber,
        public string $teamName,
        public ?string $shortName,
        public ?string $country,
        public ?string $playerName,
        public ?string $gameUid,
        public ?string $role,
    ) {}
}

