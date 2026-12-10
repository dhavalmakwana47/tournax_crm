<?php

declare(strict_types=1);

namespace App\Services\Ocr;

use App\Enums\OcrDriver;
use App\Services\Ocr\Contracts\MatchScoreboardOcrDriverInterface;

class OcrDriverManager
{
    public function __construct(
        private readonly TesseractScoreboardOcrDriver $tesseractDriver,
        private readonly GeminiScoreboardOcrDriver $geminiDriver,
    ) {}

    public function resolve(OcrDriver $driver): MatchScoreboardOcrDriverInterface
    {
        return match ($driver) {
            OcrDriver::Gemini    => $this->geminiDriver,
            OcrDriver::Tesseract => $this->tesseractDriver,
        };
    }
}

