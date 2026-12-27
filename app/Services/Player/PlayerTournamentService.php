<?php

declare(strict_types=1);

namespace App\Services\Player;

use App\Enums\TournamentStatus;
use App\Enums\TournamentTeamStatus;
use App\Exceptions\TeamException;
use App\Models\Player;
use App\Models\Tournament;
use App\Models\TournamentTeam;
use App\Repositories\Contracts\TournamentRepositoryInterface;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\DB;

class PlayerTournamentService
{
    public function __construct(
        private readonly TournamentRepositoryInterface $tournamentRepository,
    ) {}

    public function listPublic(
        int $perPage,
        ?string $status,
        ?string $search,
        ?int $gameId = null,
        ?bool $registrationOpen = null,
        ?int $participatedUserId = null,
    ): LengthAwarePaginator {
        return $this->tournamentRepository->paginatePublic(
            $perPage,
            $status,
            $search,
            $gameId,
            $registrationOpen,
            $participatedUserId,
        );
    }

    public function show(int $tournamentId): Tournament
    {
        return $this->tournamentRepository->findById($tournamentId);
    }

    public function join(int $userId, int $tournamentId, int $teamId): TournamentTeam
    {
        $tournament = $this->tournamentRepository->findById($tournamentId);

        if (! in_array($tournament->status, [TournamentStatus::Published, TournamentStatus::Live], true)) {
            throw new TeamException('Tournament is not open for registration.', 422);
        }

        $alreadyJoined = TournamentTeam::where('tournament_id', $tournamentId)
            ->where('team_id', $teamId)
            ->exists();

        if ($alreadyJoined) {
            throw new TeamException('Team is already registered in this tournament.', 422);
        }

        $playerInTeam = Player::where('team_id', $teamId)
            ->where('user_id', $userId)
            ->exists();

        if (! $playerInTeam) {
            throw new TeamException('You are not a member of this team.', 403);
        }

        return DB::transaction(fn () => TournamentTeam::create([
            'tournament_id' => $tournamentId,
            'team_id'       => $teamId,
            'status'        => TournamentTeamStatus::Pending,
            'registered_at' => now(),
        ]));
    }

    public function leave(int $userId, int $tournamentId, int $teamId): void
    {
        $playerInTeam = Player::where('team_id', $teamId)
            ->where('user_id', $userId)
            ->exists();

        if (! $playerInTeam) {
            throw new TeamException('You are not a member of this team.', 403);
        }

        $tournamentTeam = TournamentTeam::where('tournament_id', $tournamentId)
            ->where('team_id', $teamId)
            ->firstOrFail();

        if ($tournamentTeam->status === TournamentTeamStatus::CheckedIn) {
            throw new TeamException('Cannot leave a tournament after check-in.', 422);
        }

        $tournamentTeam->delete();
    }

    public function listParticipated(int $userId, int $perPage, ?string $status): LengthAwarePaginator
    {
        return $this->tournamentRepository->paginateParticipated($userId, $perPage, $status);
    }
}
