<?php

declare(strict_types=1);

namespace App\DTOs;

final class UpdateProfileDTO
{
    public function __construct(
        public readonly ?string $name,
        public readonly ?string $email,
        public readonly ?string $username,
    ) {}

    public static function fromRequest(array $data): self
    {
        return new self(
            name:     $data['name']     ?? null,
            email:    $data['email']    ?? null,
            username: $data['username'] ?? null,
        );
    }

    public function toArray(): array
    {
        return array_filter([
            'name'     => $this->name,
            'email'    => $this->email,
            'username' => $this->username,
        ], fn ($v) => $v !== null);
    }
}
