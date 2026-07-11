<?php

declare(strict_types=1);

namespace App\Repositories\Eloquent;

use App\DTOs\CreateTournamentDTO;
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

    public function paginateByUser(int $userId, int $perPage): LengthAwarePaginator
    {
        return Tournament::with(['game', 'settings'])
            ->where('created_by', $userId)
            ->latest()
            ->paginate($perPage);
    }
}
