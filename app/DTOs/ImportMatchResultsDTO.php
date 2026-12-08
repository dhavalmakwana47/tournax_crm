<?php

declare(strict_types=1);

namespace App\DTOs;

use Illuminate\Http\UploadedFile;

final readonly class ImportMatchResultsDTO
{
    public function __construct(
        public int $matchId,
        public int $organizerId,
        public UploadedFile $file,
    ) {}

    /**
     * @param array<string, mixed> $data
     */
    public static function fromRequest(array $data, UploadedFile $file, int $organizerId): self
    {
        return new self(
            matchId:     (int) $data['match_id'],
            organizerId: $organizerId,
            file:        $file,
        );
    }
}

