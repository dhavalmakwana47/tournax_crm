<?php

declare(strict_types=1);

namespace App\Enums;

enum OcrUsageStatus: string
{
    case Success = 'success';
    case Failed = 'failed';
    case RateLimited = 'rate_limited';

    public function label(): string
    {
        return match ($this) {
            self::Success     => 'Success',
            self::Failed      => 'Failed',
            self::RateLimited => 'Limit Reached',
        };
    }
}

