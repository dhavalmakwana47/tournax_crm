<?php

declare(strict_types=1);

namespace App\DTOs;

use Illuminate\Support\Str;

final class GameDTO
{
    public function __construct(
        public readonly string  $name,
        public readonly string  $slug,
        public readonly bool    $isActive,
        public readonly ?string $iconUrl,
        public readonly ?string $description,
    ) {}

    public static function fromRequest(array $data): self
    {
        return new self(
            name:        $data['name'],
            slug:        $data['slug'] ?: Str::slug($data['name']),
            isActive:    (bool) ($data['is_active'] ?? true),
            iconUrl:     $data['icon_url'] ?? null,
            description: $data['description'] ?? null,
        );
    }
}
