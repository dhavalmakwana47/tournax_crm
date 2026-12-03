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
use App\Repositories\Contracts\TournamentRepositoryInterface;
use App\Services\LeaderboardService;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class TeamService
{
    public function __construct(
        private readonly TeamRepositoryInterface $repository,
        private readonly LeaderboardService $leaderboardService,
        private readonly TournamentRepositoryInterface $tournamentRepository,
    ) {}

    public function createForTournament(CreateTeamDTO $dto, Tournament $tournament): Team
    {
        return DB::transaction(function () use ($dto, $tournament): Team {
            $locked = $this->tournamentRepository->lockForRegistration($tournament->id);

            $this->assertOrganizer($locked, $dto->createdBy);
            $this->assertSlotAvailable($locked);
            $this->assertUniqueNameInTournament($dto->name, $locked);

            $team = $this->repository->create($dto);
            $this->repository->registerToTournament($team->id, $locked->id);

            return $this->repository->findWithPlayers($team->id);
        });
    }

    public function addPlayer(CreatePlayerDTO $dto, Tournament $tournament): Player
    {
        $this->assertOrganizer($tournament, $dto->addedBy);
        $this->assertUniqueGameUidInTournament($dto->gameUid, $tournament, null);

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

        if (array_key_exists('user_id', $data)) {
            $incomingUserId = $data['user_id'] !== null && $data['user_id'] !== ''
                ? (int) $data['user_id']
                : null;
            $data['user_id'] = $incomingUserId;

            if ($incomingUserId !== null) {
                $data['claim_token'] = null;
                if ((int) ($player->user_id ?? 0) !== $incomingUserId) {
                    $data['claimed_at'] = now();
                }
            } else {
                $data['claimed_at'] = null;
                if (empty($player->claim_token)) {
                    $data['claim_token'] = 'TXC-' . Str::upper(Str::random(10));
                }
            }
        }

        return $this->repository->updatePlayer($player, $data);
    }

    public function deleteTeam(Team $team, Tournament $tournament): void
    {
        $this->assertOrganizer($tournament, auth()->id());

        $scopes = $this->repository->getAffectedScopesByTeam((int) $team->id);

        $this->repository->deleteTeam($team);

        if ($scopes !== []) {
            $this->leaderboardService->recalculateScopes($scopes);
        }
    }

    public function deletePlayer(Player $player, Tournament $tournament): void
    {
        $this->assertOrganizer($tournament, auth()->id());
        $this->repository->deletePlayer($player);
    }

    private function assertUniqueGameUidInTournament(?string $gameUid, Tournament $tournament, ?int $excludePlayerId): void
    {
        if ($gameUid === null || trim($gameUid) === '') {
            return;
        }

        $exists = Player::whereNotNull('game_uid')
            ->whereRaw('LOWER(game_uid) = ?', [strtolower(trim($gameUid))])
            ->when($excludePlayerId !== null, fn ($q) => $q->where('id', '!=', $excludePlayerId))
            ->whereHas('team.tournamentTeams', fn ($q) => $q->where('tournament_id', $tournament->id))
            ->exists();

        if ($exists) {
            throw new TeamException("Game UID '{$gameUid}' is already registered in this tournament.");
        }
    }

    private function assertOrganizer(Tournament $tournament, int $userId): void
    {
        if ((int) $tournament->created_by !== (int) $userId) {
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

    private function assertUniqueNameInTournament(string $name, Tournament $tournament): void
    {
        if ($this->repository->existsByNameInTournament($name, $tournament->id)) {
            throw \Illuminate\Validation\ValidationException::withMessages([
                'name' => "A team named '{$name}' is already registered in this tournament.",
            ]);
        }
    }
}
