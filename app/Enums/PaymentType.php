<?php

declare(strict_types=1);

namespace App\Enums;

enum PaymentType: string
{
    case Free         = 'free';
    case OneTime      = 'one_time';
    case Subscription = 'subscription';
}
