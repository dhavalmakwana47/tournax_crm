<?php

declare(strict_types=1);

namespace App\Support;

use App\Models\GameMatch;
use App\Models\User;

final class OrganizerMatchAuthorization
{
    public static function owns(GameMatch $match, ?User $user): bool
    {
        if ($user === null) {
            return false;
        }

        return self::ownsByUserId($match, (int) $user->id);
    }

    public static function ownsByUserId(GameMatch $match, int $userId): bool
    {
        $match->loadMissing(['group.round.stage.tournament', 'scrimSession.series']);

        if ($match->isScrimMatch()) {
            return (int) ($match->scrimSession?->series?->created_by) === $userId;
        }

        return $match->group?->round?->stage?->tournament !== null
            && (int) $match->group->round->stage->tournament->created_by === $userId;
    }
}
