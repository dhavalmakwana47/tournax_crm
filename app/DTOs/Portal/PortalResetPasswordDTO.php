<?php

declare(strict_types=1);

namespace App\DTOs\Portal;

final readonly class PortalResetPasswordDTO
{
    public function __construct(
        public string $resetToken,
        public string $password,
        public string $role,
    ) {}

    /**
     * @param  array<string, mixed>  $validated
     */
    public static function fromArray(array $validated): self
    {
        return new self(
            resetToken: (string) $validated['reset_token'],
            password:   (string) $validated['password'],
            role:       (string) $validated['role'],
        );
    }
}

