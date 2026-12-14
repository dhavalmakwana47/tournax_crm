<?php

declare(strict_types=1);

namespace App\DTOs\Tournament;

readonly class CastPollVoteDTO
{
    /**
     * @param array<int, int> $optionIds
     */
    public function __construct(
        public array $optionIds,
        public ?int $userId,
        public string $voterKey,
    ) {}
}
