<?php

declare(strict_types=1);

namespace App\DTOs\Admin;

use App\Enums\SubscriptionStatus;

final readonly class AdminUpdateSubscriptionStatusDTO
{
    public function __construct(
        public SubscriptionStatus $status,
    ) {}

    /**
     * @param array<string, mixed> $data
     */
    public static function fromRequest(array $data): self
    {
        return new self(
            status: SubscriptionStatus::from((string) $data['status']),
        );
    }
}

