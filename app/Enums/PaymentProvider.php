<?php

declare(strict_types=1);

namespace App\Enums;

enum PaymentProvider: string
{
    case Razorpay = 'razorpay';
    case Free     = 'free';
    case Manual   = 'manual';
}
