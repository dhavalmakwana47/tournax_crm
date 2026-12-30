<?php

declare(strict_types=1);

namespace App\DTOs;

use App\Enums\RoundStatus;

final readonly class CreateRoundDTO
{
    public function __construct(
        public int         $stageId,
        public string      $name,
        public int         $roundNumber,
        public int         $numberOfGroups,
        public RoundStatus $status = RoundStatus::Pending,
        public ?string     $description = null,
        public ?string     $startAt = null,
        public ?string     $endAt = null,
    ) {}

    public static function fromArray(array $data, int $stageId): self
    {
        return new self(
            stageId:        $stageId,
            name:           $data['name'],
            roundNumber:    (int) $data['round_number'],
            numberOfGroups: (int) ($data['number_of_groups'] ?? 1),
            status:         isset($data['status']) ? RoundStatus::from($data['status']) : RoundStatus::Pending,
            description:    filled($data['description'] ?? null) ? trim((string) $data['description']) : null,
            startAt:        filled($data['start_at'] ?? null) ? (string) $data['start_at'] : null,
            endAt:          filled($data['end_at'] ?? null) ? (string) $data['end_at'] : null,
        );
    }
}
