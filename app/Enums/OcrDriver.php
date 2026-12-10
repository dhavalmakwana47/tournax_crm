<?php

declare(strict_types=1);

namespace App\Enums;

enum OcrDriver: string
{
    case Tesseract = 'tesseract';
    case Gemini = 'gemini';

    public function label(): string
    {
        return match ($this) {
            self::Tesseract => 'Offline OCR (Tesseract)',
            self::Gemini    => 'AI Vision OCR (Google Gemini)',
        };
    }
}

