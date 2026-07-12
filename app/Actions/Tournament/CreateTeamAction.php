<?php

declare(strict_types=1);

namespace App\Actions\Tournament;

use App\DTOs\CreateTeamDTO;
use App\Models\Team;
use App\Models\Tournament;
use App\Services\TeamService;

class CreateTeamAction
{
    public function __construct(
        private readonly TeamService $service,
    ) {}

    public function handle(CreateTeamDTO $dto, Tournament $tournament): Team
    {
        return $this->service->createForTournament($dto, $tournament);
    }
}
