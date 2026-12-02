<?php

declare(strict_types=1);

namespace App\DTOs\Player;

final readonly class TournamentCheckInDTO
{
    public function __construct(
        public int $tournamentId,
        public int $teamId,
    ) {}

    /**
     * @param  array<string, mixed>  $validated
     */
    public static function fromArray(array $validated): self
    {
        return new self(
            tournamentId: (int) $validated['tournament_id'],
            teamId:       (int) $validated['team_id'],
        );
    }
}

