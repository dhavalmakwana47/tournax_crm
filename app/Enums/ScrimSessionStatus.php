<?php

declare(strict_types=1);

namespace App\Enums;

enum ScrimSessionStatus: string
{
    case Open = 'open';
    case Locked = 'locked';
    case Live = 'live';
    case Completed = 'completed';
    case Cancelled = 'cancelled';
}
