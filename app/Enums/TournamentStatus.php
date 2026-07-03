<?php

declare(strict_types=1);

namespace App\Enums;

enum TournamentStatus: string
{
    case Draft     = 'draft';
    case Published = 'published';
    case Live      = 'live';
    case Completed = 'completed';
}
