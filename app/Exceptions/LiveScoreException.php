<?php

declare(strict_types=1);

namespace App\Exceptions;

use Exception;

class LiveScoreException extends Exception
{
    private function __construct(string $message, private readonly int $statusCode = 422)
    {
        parent::__construct($message);
    }

    public static function teamNotAssigned(): self
    {
        return new self('This team is not assigned to the selected match or lobby.', 422);
    }

    public static function noTeamsAssigned(): self
    {
        return new self('Assign teams to this match (Lineup & Slots) or its parent lobby before starting live scoring.', 422);
    }

    public static function unresolvedPlacements(int $aliveCount): self
    {
        return new self(
            "{$aliveCount} teams are still marked alive. Wipe remaining eliminated teams until only 1 survivor (#1 WWCD) remains before finalizing official results.",
            422
        );
    }

    public static function invalidToken(): self
    {
        return new self('Invalid or missing OBS overlay token.', 404);
    }

    public static function cannotWipeLastSurvivor(): self
    {
        return new self('The last remaining squad cannot be wiped because they are the #1 WWCD winner.', 422);
    }

    public static function noSubmittedResults(): self
    {
        return new self('No submitted official results were found for this match.', 422);
    }

    public function getStatusCode(): int
    {
        return $this->statusCode;
    }
}

