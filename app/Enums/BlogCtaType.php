<?php

declare(strict_types=1);

namespace App\Enums;

enum BlogCtaType: string
{
    case Tournaments     = 'tournaments';
    case OrganizerSignup = 'organizer_signup';
    case Custom          = 'custom';
    case None            = 'none';

    public function label(): string
    {
        return match ($this) {
            self::Tournaments     => 'Upcoming Tournaments CTA (Players)',
            self::OrganizerSignup => 'Host Tournament CTA (Organizers)',
            self::Custom          => 'Custom CTA Button',
            self::None            => 'No Embedded CTA',
        };
    }
}

