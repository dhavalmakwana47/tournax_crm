<?php

declare(strict_types=1);

namespace App\DTOs;

final class SubscriptionFeatureDTO
{
    public function __construct(
        public readonly string  $name,
        public readonly ?string $description,
    ) {}

    public static function fromRequest(array $data): self
    {
        return new self(
            name:        $data['name'],
            description: $data['description'] ?? null,
        );
    }
}
