<?php

declare(strict_types=1);

namespace App\Services\Player;

use App\Enums\TournamentStatus;
use App\Enums\TournamentTeamStatus;
use App\Exceptions\TeamException;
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

    public function listPublic(int $perPage, ?string $status, ?string $search): LengthAwarePaginator
    {
        return $this->tournamentRepository->paginatePublic($perPage, $status, $search);
    }

    public function show(int $tournamentId): Tournament
    {
        return $this->tournamentRepository->findById($tournamentId);
    }

    public function join(int $userId, int $tournamentId, int $teamId): TournamentTeam
    {
        $tournament = $this->tournamentRepository->findById($tournamentId);

        abort_if(
            ! in_array($tournament->status, [TournamentStatus::Published, TournamentStatus::Live], true),
            422,
            'Tournament is not open for registration.'
        );

        $alreadyJoined = TournamentTeam::where('tournament_id', $tournamentId)
            ->where('team_id', $teamId)
            ->exists();

        abort_if($alreadyJoined, 422, 'Team is already registered in this tournament.');

        $playerInTeam = \App\Models\Player::where('team_id', $teamId)
            ->where('user_id', $userId)
            ->exists();

        abort_if(! $playerInTeam, 403, 'You are not a member of this team.');

        return DB::transaction(fn () => TournamentTeam::create([
            'tournament_id' => $tournamentId,
            'team_id'       => $teamId,
            'status'        => TournamentTeamStatus::Pending,
            'registered_at' => now(),
        ]));
    }

    public function leave(int $userId, int $tournamentId, int $teamId): void
    {
        $playerInTeam = \App\Models\Player::where('team_id', $teamId)
            ->where('user_id', $userId)
            ->exists();

        abort_if(! $playerInTeam, 403, 'You are not a member of this team.');

        $tournamentTeam = TournamentTeam::where('tournament_id', $tournamentId)
            ->where('team_id', $teamId)
            ->firstOrFail();

        abort_if(
            $tournamentTeam->status === TournamentTeamStatus::CheckedIn,
            422,
            'Cannot leave a tournament after check-in.'
        );

        $tournamentTeam->delete();
    }

    public function listParticipated(int $userId, int $perPage, ?string $status): LengthAwarePaginator
    {
        return $this->tournamentRepository->paginateParticipated($userId, $perPage, $status);
    }
}
