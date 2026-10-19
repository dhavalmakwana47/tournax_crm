<?php

declare(strict_types=1);

namespace App\Actions\Tournament;

use App\DTOs\UpdateTournamentDTO;
use App\Models\Tournament;
use App\Services\TournamentService;

class UpdateTournamentAction
{
    public function __construct(
        private readonly TournamentService $service,
    ) {}

    public function handle(Tournament $tournament, UpdateTournamentDTO $dto): Tournament
    {
        return $this->service->update($tournament, $dto);
    }
}
