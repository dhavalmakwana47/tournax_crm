<?php

declare(strict_types=1);

namespace App\DTOs;

use App\Enums\OcrDriver;
use Illuminate\Http\UploadedFile;

final readonly class ParseMatchResultsOcrDTO
{
    /**
     * @param list<UploadedFile> $images
     */
    public function __construct(
        public int $matchId,
        public int $organizerId,
        public array $images,
        public int $startingRank = 1,
        public OcrDriver $driver = OcrDriver::Tesseract,
    ) {}

    /**
     * @param array<string, mixed> $data
     * @param list<UploadedFile> $images
     */
    public static function fromRequest(array $data, array $images, int $organizerId): self
    {
        $defaultDriver = OcrDriver::tryFrom((string) config('services.ocr.default_driver', 'tesseract')) ?? OcrDriver::Tesseract;
        $chosenDriver  = isset($data['driver']) && is_string($data['driver'])
            ? (OcrDriver::tryFrom($data['driver']) ?? $defaultDriver)
            : $defaultDriver;

        return new self(
            matchId:      (int) $data['match_id'],
            organizerId:  $organizerId,
            images:       $images,
            startingRank: isset($data['starting_rank']) ? max(1, (int) $data['starting_rank']) : 1,
            driver:       $chosenDriver,
        );
    }
}

