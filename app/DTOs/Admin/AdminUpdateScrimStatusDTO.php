<?php

declare(strict_types=1);

namespace App\DTOs\Admin;

use App\Enums\ScrimSeriesStatus;

final readonly class AdminUpdateScrimStatusDTO
{
    public function __construct(
        public ScrimSeriesStatus $status,
    ) {}

    /**
     * @param array<string, mixed> $data
     */
    public static function fromRequest(array $data): self
    {
        return new self(
            status: ScrimSeriesStatus::from((string) $data['status']),
        );
    }
}

