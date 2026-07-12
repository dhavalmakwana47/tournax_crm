<?php

declare(strict_types=1);

namespace App\Services;

use App\DTOs\CreatePlayerDTO;
use App\DTOs\CreateTeamDTO;
use App\Exceptions\TeamException;
use App\Models\Player;
use App\Models\Team;
use App\Models\Tournament;
use App\Repositories\Contracts\TeamRepositoryInterface;

class TeamService
{
    public function __construct(
        private readonly TeamRepositoryInterface $repository,
    ) {}

    public function createForTournament(CreateTeamDTO $dto, Tournament $tournament): Team
    {
        $this->assertOrganizer($tournament, $dto->createdBy);
        $this->assertSlotAvailable($tournament);
        $this->assertUniqueNameInTournament($dto->name, $tournament);

        $team = $this->repository->create($dto);
        $this->repository->registerToTournament($team->id, $tournament->id);

        return $this->repository->findWithPlayers($team->id);
    }

    public function addPlayer(CreatePlayerDTO $dto, Tournament $tournament): Player
    {
        $this->assertOrganizer($tournament, $dto->addedBy);
        $this->assertPlayerSlotAvailable($dto->teamId, $tournament->max_players_per_team);

        return $this->repository->addPlayer($dto);
    }

    public function updateTeam(array $data, Team $team, Tournament $tournament): Team
    {
        $this->assertOrganizer($tournament, auth()->id());

        return $this->repository->updateTeam($team, $data);
    }

    public function updatePlayer(array $data, Player $player, Tournament $tournament): Player
    {
        $this->assertOrganizer($tournament, auth()->id());

        return $this->repository->updatePlayer($player, $data);
    }

    public function deleteTeam(Team $team, Tournament $tournament): void
    {
        $this->assertOrganizer($tournament, auth()->id());
        $this->repository->deleteTeam($team);
    }

    public function deletePlayer(Player $player, Tournament $tournament): void
    {
        $this->assertOrganizer($tournament, auth()->id());
        $this->repository->deletePlayer($player);
    }

    private function assertOrganizer(Tournament $tournament, int $userId): void
    {
        if ($tournament->created_by !== $userId) {
            throw new TeamException('Only the tournament organizer can perform this action.', 403);
        }
    }

    private function assertSlotAvailable(Tournament $tournament): void
    {
        $registered = $tournament->tournamentTeams()->count();

        if ($registered >= $tournament->max_teams) {
            throw new TeamException("Tournament is full. Maximum {$tournament->max_teams} teams allowed.");
        }
    }

    private function assertPlayerSlotAvailable(int $teamId, int $maxPlayers): void
    {
        if ($this->repository->playerCount($teamId) >= $maxPlayers) {
            throw new TeamException("Team already has the maximum {$maxPlayers} players allowed.");
        }
    }

    private function assertUniqueNameInTournament(string $name, Tournament $tournament): void
    {
        if ($this->repository->existsByNameInTournament($name, $tournament->id)) {
            throw new TeamException("A team named '{$name}' is already registered in this tournament.");
        }
    }
}
