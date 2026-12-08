<?php

declare(strict_types=1);

namespace App\DTOs;

final readonly class ImportedSeedingRowDTO
{
    public function __construct(
        public int $rowNumber,
        public string $groupName,
        public string $teamName,
        public ?string $shortName,
        public ?string $rawSeed,
    ) {}
}

