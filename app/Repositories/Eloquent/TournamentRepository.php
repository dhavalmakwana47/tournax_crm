<?php

declare(strict_types=1);

namespace App\Repositories\Eloquent;

use App\DTOs\CreateTournamentDTO;
use App\DTOs\UpdateTournamentDTO;
use App\Enums\TournamentStatus;
use App\Models\Tournament;
use App\Repositories\Contracts\TournamentRepositoryInterface;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Str;

class TournamentRepository implements TournamentRepositoryInterface
{
    public function create(CreateTournamentDTO $dto): Tournament
    {
        return \DB::transaction(function () use ($dto): Tournament {
            $tournament = Tournament::create([
                'game_id'              => $dto->gameId,
                'name'                 => $dto->name,
                'slug'                 => Str::slug($dto->name) . '-' . Str::random(6),
                'description'          => $dto->description,
                'mode'                 => $dto->mode,
                'tournament_type'      => $dto->tournamentType,
                'status'               => $dto->status,
                'max_teams'            => $dto->maxTeams,
                'max_players_per_team' => $dto->maxPlayersPerTeam,
                'start_date'           => $dto->startDate,
                'end_date'             => $dto->endDate,
                'created_by'           => $dto->createdBy,
            ]);

            $tournament->settings()->create([
                'registration_start' => $dto->registrationStart,
                'registration_end'   => $dto->registrationEnd,
                'check_in_enabled'   => $dto->checkInEnabled,
                'allow_substitute'   => $dto->allowSubstitute,
                'auto_qualify'       => $dto->autoQualify,
                'leaderboard_type'   => $dto->leaderboardType,
                'rules'              => $dto->rules,
            ]);

            return $tournament->refresh()->load('settings', 'game');
        });
    }

    public function paginateByUser(int $userId, int $perPage, ?string $status = null, array $with = []): LengthAwarePaginator
    {
        return Tournament::with($with)
            ->where('created_by', $userId)
            ->when($status, fn ($q) => $q->where('status', $status))
            ->latest()
            ->paginate($perPage);
    }

    public function findById(int $id): Tournament
    {
        return Tournament::with(['game', 'settings'])->findOrFail($id);
    }

    public function paginatePublic(int $perPage, ?string $status = null, ?string $search = null): LengthAwarePaginator
    {
        return Tournament::with(['game', 'settings'])
            ->whereIn('status', [TournamentStatus::Published->value, TournamentStatus::Live->value])
            ->when($status, fn ($q) => $q->where('status', $status))
            ->when($search, fn ($q) => $q->where('name', 'like', "%{$search}%"))
            ->latest()
            ->paginate($perPage);
    }

    public function paginateParticipated(int $userId, int $perPage, ?string $status = null): LengthAwarePaginator
    {
        return Tournament::with(['game', 'settings'])
            ->whereHas('tournamentTeams.team.players', fn ($q) => $q->where('user_id', $userId))
            ->when($status, fn ($q) => $q->where('status', $status))
            ->latest()
            ->paginate($perPage);
    }

    public function update(Tournament $tournament, UpdateTournamentDTO $dto): Tournament
    {
        return \DB::transaction(function () use ($tournament, $dto): Tournament {
            $tournament->update(array_filter([
                'name'                 => $dto->name,
                'description'          => $dto->description,
                'mode'                 => $dto->mode,
                'tournament_type'      => $dto->tournamentType,
                'status'               => $dto->status,
                'max_teams'            => $dto->maxTeams,
                'max_players_per_team' => $dto->maxPlayersPerTeam,
                'start_date'           => $dto->startDate,
                'end_date'             => $dto->endDate,
            ], fn ($v) => $v !== null));

            $tournament->settings()->update(array_filter([
                'registration_start' => $dto->registrationStart,
                'registration_end'   => $dto->registrationEnd,
                'check_in_enabled'   => $dto->checkInEnabled,
                'allow_substitute'   => $dto->allowSubstitute,
                'auto_qualify'       => $dto->autoQualify,
                'leaderboard_type'   => $dto->leaderboardType,
                'rules'              => $dto->rules,
            ], fn ($v) => $v !== null));

            return $tournament->refresh()->load('settings', 'game');
        });
    }

    public function updateStatus(Tournament $tournament, TournamentStatus $status): Tournament
    {
        $tournament->update(['status' => $status->value]);

        return $tournament->refresh()->load('settings', 'game');
    }

    public function countByUser(int $userId, ?array $statuses = null): int
    {
        return Tournament::where('created_by', $userId)
            ->when($statuses !== null, fn ($q) => $q->whereIn('status', $statuses))
            ->count();
    }
}
