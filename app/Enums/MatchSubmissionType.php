<?php

declare(strict_types=1);

namespace App\Enums;

enum MatchSubmissionType: string
{
    case Proof   = 'proof';
    case Dispute = 'dispute';

    public function label(): string
    {
        return match ($this) {
            self::Proof   => 'Result Proof',
            self::Dispute => 'Score / Kill Dispute',
        };
    }
}

