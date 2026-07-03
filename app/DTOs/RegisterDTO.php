<?php

declare(strict_types=1);

namespace App\DTOs;

final class RegisterDTO
{
    public function __construct(
        public readonly string $role,
        public readonly string $name,
        public readonly string $username,
        public readonly string $email,
        public readonly string $password,
    ) {}

    public static function fromRequest(array $data): self
    {
        return new self(
            role:     $data['role'],
            name:     trim($data['name']),
            username: trim($data['username']),
            email:    trim(strtolower($data['email'])),
            password: $data['password'],
        );
    }
}
