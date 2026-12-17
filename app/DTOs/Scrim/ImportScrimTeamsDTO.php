<?php

declare(strict_types=1);

namespace App\DTOs\Scrim;

use Illuminate\Http\UploadedFile;

final readonly class ImportScrimTeamsDTO
{
    public function __construct(
        public int $seriesId,
        public int $sessionId,
        public int $organizerId,
        public UploadedFile $file,
        public bool $skipExisting = true,
    ) {}

    /**
     * @param array<string, mixed> $data
     */
    public static function fromRequest(array $data, UploadedFile $file, int $seriesId, int $sessionId, int $organizerId): self
    {
        return new self(
            seriesId:     $seriesId,
            sessionId:    $sessionId,
            organizerId:  $organizerId,
            file:         $file,
            skipExisting: array_key_exists('skip_existing', $data) ? (bool) $data['skip_existing'] : true,
        );
    }
}

