<?php

declare(strict_types=1);

namespace App\DTOs\Ocr;

use App\Enums\AiFeature;
use App\Enums\OcrDriver;
use App\Enums\OcrUsageStatus;

final readonly class LogOcrUsageDTO
{
    public function __construct(
        public int $userId,
        public ?int $matchId,
        public OcrDriver $driver,
        public ?string $model,
        public int $imagesCount,
        public int $promptTokens,
        public int $candidatesTokens,
        public int $totalTokens,
        public OcrUsageStatus $status,
        public ?string $errorMessage = null,
        public int $durationMs = 0,
        public string $keySource = 'system',
        public AiFeature $feature = AiFeature::Ocr,
    ) {}
}
