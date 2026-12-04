<?php

declare(strict_types=1);

namespace App\Enums;

enum SubscriptionStatus: string
{
    case Active   = 'active';
    case Expired  = 'expired';
    case Pending  = 'pending';
    case Cancelled = 'cancelled';
}
