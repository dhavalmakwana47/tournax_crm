<?php

declare(strict_types=1);

namespace App\Enums;

enum MatchType: string
{
    case Simple = 'simple';
    case RoundRobin = 'round_robin';
}
