<?php

declare(strict_types=1);

namespace App\Repositories\Eloquent;

use App\DTOs\CreatePlayerDTO;
use App\DTOs\CreateTeamDTO;
use App\Enums\TournamentTeamStatus;
use App\Models\Player;
use App\Models\Team;
use App\Models\TournamentTeam;
use App\Repositories\Contracts\TeamRepositoryInterface;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\DB;

class TeamRepository implements TeamRepositoryInterface
{
    public function create(CreateTeamDTO $dto): Team
    {
        return Team::create([
            'name' => $dto->name,
            'short_name' => $dto->shortName,
            'country' => $dto->country,
            'owner_id' => $dto->createdBy,
            'created_by' => $dto->createdBy,
        ]);
    }

    public function addPlayer(CreatePlayerDTO $dto): Player
    {
        return Player::create([
            'team_id' => $dto->teamId,
            'user_id' => $dto->userId,
            'name' => $dto->name,
            'game_uid' => $dto->gameUid,
            'role' => $dto->role,
            'country' => $dto->country,
            'added_by' => $dto->addedBy,
        ]);
    }

    public function findWithPlayers(int $teamId): Team
    {
        return Team::with('players.user')->findOrFail($teamId);
    }

    public function getByTournament(int $tournamentId): Collection
    {
        return Team::with('players.user')
            ->whereHas('tournamentTeams', fn ($q) => $q->where('tournament_id', $tournamentId))
            ->get();
    }

    public function registerToTournament(
        int $teamId,
        int $tournamentId,
        TournamentTeamStatus $status = TournamentTeamStatus::Pending,
    ): void {
        TournamentTeam::create([
            'tournament_id' => $tournamentId,
            'team_id'       => $teamId,
            'status'        => $status->value,
            'registered_at' => now(),
        ]);
    }

    public function isRegistered(int $teamId, int $tournamentId): bool
    {
        return TournamentTeam::where('tournament_id', $tournamentId)
            ->where('team_id', $teamId)
            ->exists();
    }

    public function playerCount(int $teamId): int
    {
        return Player::where('team_id', $teamId)->count();
    }

    public function existsByNameInTournament(string $name, int $tournamentId): bool
    {
        return Team::whereHas(
            'tournamentTeams',
            fn ($q) => $q->where('tournament_id', $tournamentId)
        )->whereRaw('LOWER(name) = ?', [strtolower($name)])->exists();
    }

    public function updateTeam(Team $team, array $data): Team
    {
        $team->update($data);

        return $team->load('players');
    }

    public function updatePlayer(Player $player, array $data): Player
    {
        $player->update($data);

        return $player->fresh();
    }

    public function deleteTeam(Team $team): void
    {
        $team->players()->delete();
        $team->tournamentTeams()->delete();
        $team->delete();
    }

    public function findPlayer(int $playerId): Player
    {
        return Player::with('team.tournamentTeams.tournament')->findOrFail($playerId);
    }

    public function deletePlayer(Player $player): void
    {
        $player->delete();
    }

    public function isUserRegisteredInTournament(int $userId, int $tournamentId, ?int $excludePlayerId = null): bool
    {
        return Player::whereNotNull('user_id')
            ->where('user_id', $userId)
            ->when($excludePlayerId !== null, fn ($q) => $q->where('id', '!=', $excludePlayerId))
            ->whereHas('team.tournamentTeams', fn ($q) => $q->where('tournament_id', $tournamentId))
            ->exists();
    }

    public function countTournamentTeamsByOrganizer(int $organizerId): int
    {
        return TournamentTeam::whereHas(
            'tournament',
            fn ($q) => $q->where('created_by', $organizerId),
        )->count();
    }

    public function countTournamentTeams(int $tournamentId): int
    {
        return TournamentTeam::where('tournament_id', $tournamentId)->count();
    }

    public function getRegisteredTeamNamesInTournament(int $tournamentId): array
    {
        return Team::whereHas(
            'tournamentTeams',
            fn ($q) => $q->where('tournament_id', $tournamentId),
        )
            ->pluck('name')
            ->map(static fn (string $name): string => mb_strtolower(trim($name)))
            ->values()
            ->all();
    }

    public function getRegisteredGameUidsInTournament(int $tournamentId): array
    {
        return Player::whereNotNull('game_uid')
            ->where('game_uid', '!=', '')
            ->whereHas('team.tournamentTeams', fn ($q) => $q->where('tournament_id', $tournamentId))
            ->pluck('game_uid')
            ->map(static fn (string $uid): string => strtolower(trim($uid)))
            ->values()
            ->all();
    }

    /**
     * @return array<array{group_id:int,round_id:int,stage_id:int,tournament_id:int}>
     */
    public function getAffectedScopesByTeam(int $teamId): array
    {
        return DB::table('match_results')
            ->join('matches', 'matches.id', '=', 'match_results.match_id')
            ->join('groups', 'groups.id', '=', 'matches.group_id')
            ->join('rounds', 'rounds.id', '=', 'groups.round_id')
            ->join('stages', 'stages.id', '=', 'rounds.stage_id')
            ->where('match_results.team_id', $teamId)
            ->select(
                'groups.id as group_id',
                'rounds.id as round_id',
                'stages.id as stage_id',
                'stages.tournament_id',
            )
            ->distinct()
            ->get()
            ->map(fn ($row) => [
                'group_id'      => (int) $row->group_id,
                'round_id'      => (int) $row->round_id,
                'stage_id'      => (int) $row->stage_id,
                'tournament_id' => (int) $row->tournament_id,
            ])
            ->all();
    }
}
