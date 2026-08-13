<?php

declare(strict_types=1);

namespace App\Repositories\Eloquent;

use App\DTOs\CreateMatchDTO;
use App\Models\GameMatch;
use App\Repositories\Contracts\MatchRepositoryInterface;
use Illuminate\Database\Eloquent\Collection;

class MatchRepository implements MatchRepositoryInterface
{
    public function create(CreateMatchDTO $dto): GameMatch
    {
        return GameMatch::create([
            'group_id'     => $dto->groupId,
            'match_number' => $dto->matchNumber,
            'name'         => $dto->name,
            'map'          => $dto->map,
            'scheduled_at' => $dto->scheduledAt,
            'status'       => $dto->status,
        ]);
    }

    public function nextMatchNumber(int $groupId): int
    {
        return (int) GameMatch::where('group_id', $groupId)->max('match_number') + 1;
    }

    public function getByGroup(int $groupId, ?string $status = null): Collection
    {
        $query = GameMatch::with('teams')
            ->where('group_id', $groupId);

        if ($status !== null && $status !== '' && $status !== 'all') {
            if ($status === 'upcoming') {
                $query->whereIn('status', ['scheduled', 'upcoming']);
            } else {
                $query->where('status', $status);
            }
        }

        return $query->orderBy('match_number')->get();
    }

    public function findById(int $matchId): GameMatch
    {
        return GameMatch::with('teams')->findOrFail($matchId);
    }

    public function update(GameMatch $match, array $data): GameMatch
    {
        $match->update($data);

        return $match->fresh()->load('teams');
    }

    public function delete(GameMatch $match): void
    {
        $match->delete();
    }

    public function addTeam(GameMatch $match, int $teamId, ?int $slot, ?string $lane): void
    {
        $match->teams()->syncWithoutDetaching([
            $teamId => [
                'slot'   => $slot,
                'lane'   => $lane,
                'status' => \App\Enums\MatchTeamStatus::Confirmed->value,
            ],
        ]);
    }

    public function removeTeam(GameMatch $match, int $teamId): void
    {
        $match->teams()->detach($teamId);
    }
}
