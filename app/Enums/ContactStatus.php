<?php

declare(strict_types=1);

namespace App\Enums;

enum ContactStatus: string
{
    case Pending = 'pending';
    case Resolved = 'resolved';
    case Ignored = 'ignored';
}
