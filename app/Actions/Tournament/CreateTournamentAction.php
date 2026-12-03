<?php

declare(strict_types=1);

namespace App\Actions\Tournament;

use App\Actions\Game\ResolveDefaultGameAction;
use App\DTOs\CreateTournamentDTO;
use App\Models\Tournament;
use App\Services\TournamentService;

class CreateTournamentAction
{
    public function __construct(
        private readonly TournamentService $service,
        private readonly ResolveDefaultGameAction $resolveGame,
    ) {}

    public function handle(CreateTournamentDTO $dto): Tournament
    {
        if ($dto->gameId === 0) {
            $dto = $dto->withGameId($this->resolveGame->handle()->id);
        }

        return $this->service->create($dto);
    }
}
