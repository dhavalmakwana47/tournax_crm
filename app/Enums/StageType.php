<?php

declare(strict_types=1);

namespace App\Enums;

enum StageType: string
{
    case Qualifier   = 'qualifier';
    case League      = 'league';
    case SemiFinal   = 'semi_final';
    case GrandFinal  = 'grand_final';
    case Knockout    = 'knockout';
    case Swiss       = 'swiss';
}
