<?php

declare(strict_types=1);

namespace App\DTOs;

use Illuminate\Http\UploadedFile;

final readonly class ImportTeamsPlayersDTO
{
    public function __construct(
        public int $tournamentId,
        public int $organizerId,
        public UploadedFile $file,
        public bool $skipExisting = true,
    ) {}

    /**
     * @param array<string, mixed> $data
     */
    public static function fromRequest(array $data, UploadedFile $file, int $organizerId): self
    {
        return new self(
            tournamentId: (int) $data['tournament_id'],
            organizerId:  $organizerId,
            file:         $file,
            skipExisting: array_key_exists('skip_existing', $data) ? (bool) $data['skip_existing'] : true,
        );
    }
}

