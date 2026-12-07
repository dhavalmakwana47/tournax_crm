<?php

declare(strict_types=1);

namespace App\DTOs;

use App\Enums\TournamentStatus;

final readonly class AdminUpdateTournamentStatusDTO
{
    public function __construct(
        public TournamentStatus $status,
    ) {}

    /**
     * @param array<string, mixed> $data
     */
    public static function fromRequest(array $data): self
    {
        return new self(
            status: TournamentStatus::from((string) $data['status']),
        );
    }
}

