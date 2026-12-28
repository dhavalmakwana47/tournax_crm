<?php

declare(strict_types=1);

namespace App\Exceptions;

use Exception;

class LiveScoreException extends Exception
{
    /**
     * @param array<string, mixed> $meta
     */
    private function __construct(
        string $message,
        private readonly int $statusCode = 422,
        private readonly ?string $reason = null,
        private readonly array $meta = [],
    ) {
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

    public static function staleState(int $currentVersion, string $currentStatus): self
    {
        return new self(
            'Another tab or device updated or submitted scores for this match. Load the latest data before making more changes.',
            409,
            'stale_state',
            [
                'conflict'     => true,
                'reason'       => 'stale_state',
                'live_version' => $currentVersion,
                'match_status' => $currentStatus,
            ]
        );
    }

    public static function alreadyCompleted(int $currentVersion): self
    {
        return new self(
            'This match has already been finalized/submitted from another tab or device. Load the latest data or click Re-open Live Scoring to edit.',
            409,
            'already_completed',
            [
                'conflict'     => true,
                'reason'       => 'already_completed',
                'live_version' => $currentVersion,
                'match_status' => 'completed',
            ]
        );
    }

    public function getStatusCode(): int
    {
        return $this->statusCode;
    }

    public function getReason(): ?string
    {
        return $this->reason;
    }

    /**
     * @return array<string, mixed>
     */
    public function getMeta(): array
    {
        return $this->meta;
    }

    public function isConflict(): bool
    {
        return $this->statusCode === 409;
    }
}
