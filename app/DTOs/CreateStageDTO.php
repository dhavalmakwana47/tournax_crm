<?php

declare(strict_types=1);

namespace App\DTOs;

use App\Enums\StageStatus;
use App\Enums\StageType;

final readonly class CreateStageDTO
{
    public function __construct(
        public int          $tournamentId,
        public string       $name,
        public StageType    $stageType,
        public int          $order,
        public StageStatus  $status = StageStatus::Pending,
        public ?string      $description = null,
        public ?string      $startAt = null,
        public ?string      $endAt = null,
    ) {}

    public static function fromArray(array $data, int $tournamentId): self
    {
        return new self(
            tournamentId: $tournamentId,
            name:         $data['name'],
            stageType:    StageType::from($data['stage_type']),
            order:        (int) $data['order'],
            status:       isset($data['status']) ? StageStatus::from($data['status']) : StageStatus::Pending,
            description:  filled($data['description'] ?? null) ? trim((string) $data['description']) : null,
            startAt:      filled($data['start_at'] ?? null) ? (string) $data['start_at'] : null,
            endAt:        filled($data['end_at'] ?? null) ? (string) $data['end_at'] : null,
        );
    }
}
