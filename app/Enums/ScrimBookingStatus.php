<?php

declare(strict_types=1);

namespace App\Enums;

enum ScrimBookingStatus: string
{
    case Pending = 'pending';
    case Confirmed = 'confirmed';
    case Rejected = 'rejected';
    case Cancelled = 'cancelled';
    case Waitlisted = 'waitlisted';
}
