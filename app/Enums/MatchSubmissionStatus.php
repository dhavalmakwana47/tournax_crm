<?php

declare(strict_types=1);

namespace App\Enums;

enum MatchSubmissionStatus: string
{
    case Pending  = 'pending';
    case Approved = 'approved';
    case Rejected = 'rejected';

    public function label(): string
    {
        return match ($this) {
            self::Pending  => 'Pending Review',
            self::Approved => 'Verified / Resolved',
            self::Rejected => 'Declined',
        };
    }
}

