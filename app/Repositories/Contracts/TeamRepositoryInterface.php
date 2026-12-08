<?php

declare(strict_types=1);

namespace App\Repositories\Contracts;

use App\DTOs\CreatePlayerDTO;
use App\DTOs\CreateTeamDTO;
use App\Enums\TournamentTeamStatus;
use App\Models\Player;
use App\Models\Team;
use Illuminate\Database\Eloquent\Collection;

interface TeamRepositoryInterface
{
    public function create(CreateTeamDTO $dto): Team;

    public function addPlayer(CreatePlayerDTO $dto): Player;

    public function findWithPlayers(int $teamId): Team;

    public function getByTournament(int $tournamentId): Collection;

    public function registerToTournament(
        int $teamId,
        int $tournamentId,
        TournamentTeamStatus $status = TournamentTeamStatus::Pending,
    ): void;

    public function isRegistered(int $teamId, int $tournamentId): bool;

    public function playerCount(int $teamId): int;

    public function existsByNameInTournament(string $name, int $tournamentId): bool;

    public function updateTeam(Team $team, array $data): Team;

    public function updatePlayer(Player $player, array $data): Player;

    public function deleteTeam(Team $team): void;

    public function findPlayer(int $playerId): Player;

    public function deletePlayer(Player $player): void;

    public function isUserRegisteredInTournament(int $userId, int $tournamentId, ?int $excludePlayerId = null): bool;

    public function countTournamentTeamsByOrganizer(int $organizerId): int;

    public function countTournamentTeams(int $tournamentId): int;

    /**
     * @return list<string>
     */
    public function getRegisteredTeamNamesInTournament(int $tournamentId): array;

    /**
     * @return list<string>
     */
    public function getRegisteredGameUidsInTournament(int $tournamentId): array;

    /**
     * @return array<array{group_id:int,round_id:int,stage_id:int,tournament_id:int}>
     */
    public function getAffectedScopesByTeam(int $teamId): array;
}
