<?php

declare(strict_types=1);

namespace App\DTOs\Tournament;

use App\Enums\OcrDriver;

final readonly class ScanMatchSubmissionOcrDTO
{
    public function __construct(
        public int $submissionId,
        public int $organizerId,
        public OcrDriver $driver,
        public int $startingRank = 1,
    ) {}

    /**
     * @param array<string, mixed> $validated
     */
    public static function fromRequest(array $validated, int $submissionId, int $organizerId): self
    {
        $defaultDriver = OcrDriver::tryFrom((string) config('services.ocr.default_driver', 'tesseract')) ?? OcrDriver::Tesseract;
        $driver = isset($validated['driver']) && is_string($validated['driver'])
            ? (OcrDriver::tryFrom($validated['driver']) ?? $defaultDriver)
            : $defaultDriver;

        return new self(
            submissionId: $submissionId,
            organizerId:  $organizerId,
            driver:       $driver,
            startingRank: isset($validated['starting_rank']) ? max(1, (int) $validated['starting_rank']) : 1,
        );
    }
}

