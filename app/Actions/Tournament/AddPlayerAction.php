<?php

declare(strict_types=1);

namespace App\Actions\Tournament;

use App\DTOs\CreatePlayerDTO;
use App\Models\Player;
use App\Models\Tournament;
use App\Services\TeamService;

class AddPlayerAction
{
    public function __construct(
        private readonly TeamService $service,
    ) {}

    public function handle(CreatePlayerDTO $dto, Tournament $tournament): Player
    {
        return $this->service->addPlayer($dto, $tournament);
    }
}
