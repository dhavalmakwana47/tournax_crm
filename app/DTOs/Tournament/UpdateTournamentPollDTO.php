<?php

declare(strict_types=1);

namespace App\DTOs\Tournament;

use App\Enums\PollScope;
use App\Enums\PollVoterScope;
use Illuminate\Support\Carbon;

readonly class UpdateTournamentPollDTO
{
    /**
     * @param array<int, array{id: int|null, label: string, team_id: int|null, player_id: int|null}> $options
     */
    public function __construct(
        public int $organizerId,
        public string $title,
        public ?string $description,
        public PollScope $scope,
        public PollVoterScope $voterScope,
        public bool $allowMultiple,
        public ?int $maxSelections,
        public ?int $stageId,
        public ?int $roundId,
        public ?int $matchId,
        public ?Carbon $opensAt,
        public ?Carbon $closesAt,
        public array $options,
        public ?int $scrimSessionId = null,
    ) {}
}

