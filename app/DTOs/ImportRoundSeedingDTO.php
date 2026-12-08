<?php

declare(strict_types=1);

namespace App\DTOs;

use Illuminate\Http\UploadedFile;

final readonly class ImportRoundSeedingDTO
{
    public function __construct(
        public int $roundId,
        public int $organizerId,
        public UploadedFile $file,
        public bool $replaceExisting = false,
    ) {}

    /**
     * @param array<string, mixed> $data
     */
    public static function fromRequest(array $data, UploadedFile $file, int $organizerId): self
    {
        return new self(
            roundId:         (int) $data['round_id'],
            organizerId:     $organizerId,
            file:            $file,
            replaceExisting: array_key_exists('replace_existing', $data) && (bool) $data['replace_existing'],
        );
    }
}

