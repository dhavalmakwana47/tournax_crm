<?php

declare(strict_types=1);

namespace App\DTOs;

final readonly class UpdatePasswordDTO
{
    public function __construct(
        public string $password,
    ) {}

    /**
     * @param array<string, mixed> $data
     */
    public static function fromRequest(array $data): self
    {
        return new self(
            password: (string) $data['password'],
        );
    }
}

