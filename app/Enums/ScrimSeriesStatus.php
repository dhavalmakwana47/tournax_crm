<?php

declare(strict_types=1);

namespace App\Enums;

enum ScrimSeriesStatus: string
{
    case Draft = 'draft';
    case Active = 'active';
    case Paused = 'paused';
    case Closed = 'closed';
}
