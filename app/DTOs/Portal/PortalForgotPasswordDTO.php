<?php

declare(strict_types=1);

namespace App\DTOs\Portal;

final readonly class PortalForgotPasswordDTO
{
    public function __construct(
        public string $email,
        public string $role,
    ) {}

    /**
     * @param  array<string, mixed>  $validated
     */
    public static function fromArray(array $validated): self
    {
        return new self(
            email: (string) $validated['email'],
            role:  (string) $validated['role'],
        );
    }
}

