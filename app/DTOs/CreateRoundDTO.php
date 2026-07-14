<?php

declare(strict_types=1);

namespace App\DTOs;

final readonly class CreateRoundDTO
{
    public function __construct(
        public int    $stageId,
        public string $name,
        public int    $roundNumber,
        public int    $numberOfGroups,
    ) {}

    public static function fromArray(array $data, int $stageId): self
    {
        return new self(
            stageId:        $stageId,
            name:           $data['name'],
            roundNumber:    (int) $data['round_number'],
            numberOfGroups: (int) ($data['number_of_groups'] ?? 1),
        );
    }
}
