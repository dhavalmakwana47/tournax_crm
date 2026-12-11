<?php

declare(strict_types=1);

namespace App\Enums;

enum AiFeature: string
{
    case Ocr = 'ocr';
    case TournamentCopilot = 'tournament_copilot';

    public function label(): string
    {
        return match ($this) {
            self::Ocr => 'Scoreboard OCR',
            self::TournamentCopilot => 'Setup Copilot',
        };
    }
}
