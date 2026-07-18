<?php

declare(strict_types=1);

namespace App\DTOs;

final readonly class CreatePointSystemDTO
{
    public function __construct(
        public ?int   $groupId,
        public string $name,
        public string $code,
        public float  $killPoint,
        public ?string $description,
        public bool   $isDefault,
        public bool   $status,
        public array  $rules,
    ) {}

    public static function fromArray(array $data, ?int $groupId): self
    {
        return new self(
            groupId:     $groupId,
            name:        $data['name'],
            code:        $data['code'],
            killPoint:   (float) $data['kill_point'],
            description: $data['description'] ?? null,
            isDefault:   (bool) ($data['is_default'] ?? false),
            status:      (bool) ($data['status'] ?? true),
            rules:       $data['rules'] ?? [],
        );
    }
}
