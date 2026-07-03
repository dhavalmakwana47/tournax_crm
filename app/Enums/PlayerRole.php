<?php

declare(strict_types=1);

namespace App\Enums;

enum PlayerRole: string
{
    case Fragger  = 'fragger';
    case Support  = 'support';
    case IGL      = 'igl';
    case Sniper   = 'sniper';
    case Scout    = 'scout';
}
