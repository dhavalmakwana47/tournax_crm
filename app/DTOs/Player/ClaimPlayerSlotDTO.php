<?php

declare(strict_types=1);

namespace App\DTOs\Player;

final readonly class ClaimPlayerSlotDTO
{
    public function __construct(
        public string $claimToken,
    ) {}

    /**
     * @param  array<string, mixed>  $validated
     */
    public static function fromArray(array $validated): self
    {
        return new self(
            claimToken: strtoupper(trim((string) $validated['claim_token'])),
        );
    }
}

