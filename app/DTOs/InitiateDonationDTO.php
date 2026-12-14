<?php

namespace App\DTOs;

readonly class InitiateDonationDTO
{
    public function __construct(
        public ?int $userId,
        public string $donorName,
        public string $donorEmail,
        public ?string $donorPhone,
        public int $amount,
        public ?string $message,
        public bool $isAnonymous,
        public bool $acceptedTerms,
    ) {}
}

