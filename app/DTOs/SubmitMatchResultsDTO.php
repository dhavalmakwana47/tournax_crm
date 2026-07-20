<?php

declare(strict_types=1);

namespace App\DTOs;

final readonly class SubmitMatchResultsDTO
{
    /**
     * @param TeamResultDTO[] $results
     */
    public function __construct(
        public int   $matchId,
        public array $results,
    ) {}

    public static function fromArray(array $data, int $matchId): self
    {
        $results = [];
        if (isset($data['results']) && is_array($data['results'])) {
            foreach ($data['results'] as $resultData) {
                $results[] = TeamResultDTO::fromArray($resultData);
            }
        }

        return new self(
            matchId: $matchId,
            results: $results,
        );
    }
}
