<?php

declare(strict_types=1);

namespace App\Enums;

enum PollVoterScope: string
{
    case Public = 'public';
    case Authenticated = 'authenticated';
    case Participants = 'participants';

    public function label(): string
    {
        return match ($this) {
            self::Public => 'Open Public',
            self::Authenticated => 'Signed-in Users',
            self::Participants => 'Registered Players Only',
        };
    }
}

