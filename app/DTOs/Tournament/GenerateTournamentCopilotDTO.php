<?php

declare(strict_types=1);

namespace App\DTOs\Tournament;

use App\Enums\TournamentCopilotTone;
use App\Http\Requests\Tournament\GenerateTournamentSetupRequest;

final readonly class GenerateTournamentCopilotDTO
{
    public function __construct(
        public string $prompt,
        public ?int $gameId,
        public ?string $startDate,
        public ?TournamentCopilotTone $tone,
    ) {}

    public static function fromRequest(GenerateTournamentSetupRequest $request): self
    {
        $data = $request->validated();

        return new self(
            prompt: trim((string) $data['prompt']),
            gameId: isset($data['game_id']) ? (int) $data['game_id'] : null,
            startDate: isset($data['start_date']) ? (string) $data['start_date'] : null,
            tone: isset($data['tone']) ? TournamentCopilotTone::from((string) $data['tone']) : null,
        );
    }
}
