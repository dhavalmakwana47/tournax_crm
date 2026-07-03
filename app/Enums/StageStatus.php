<?php

declare(strict_types=1);

namespace App\Enums;

enum StageStatus: string
{
    case Pending   = 'pending';
    case Active    = 'active';
    case Completed = 'completed';
}
