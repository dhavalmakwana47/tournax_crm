<?php

declare(strict_types=1);

namespace App\Repositories\Eloquent;

use App\DTOs\CreateMatchDTO;
use App\Enums\MatchStatus;
use App\Enums\MatchType;
use App\Models\GameMatch;
use App\Models\LiveMatchScore;
use App\Models\MatchResult;
use App\Repositories\Contracts\MatchRepositoryInterface;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\DB;

class MatchRepository implements MatchRepositoryInterface
{
    public function create(CreateMatchDTO $dto): GameMatch
    {
        return GameMatch::create([
            'group_id'          => $dto->groupId,
            'match_number'      => $dto->matchNumber,
            'name'              => $dto->name,
            'map'               => $dto->map,
            'room_id'           => $dto->roomId,
            'room_password'     => $dto->roomPassword,
            'room_published_at' => $dto->roomPublishedAt,
            'scheduled_at'      => $dto->scheduledAt,
            'status'            => $dto->status,
            'match_type'        => $dto->matchType ?? MatchType::Simple,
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

    public function findWithResultRelations(int $matchId): GameMatch
    {
        return GameMatch::with([
            'group.round.stage.tournament',
            'group.teams',
            'scrimSession.series',
            'teams.players',
            'results.team',
            'playerResults.team',
            'playerResults.player',
        ])->findOrFail($matchId);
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

    public function hasTeamResults(int $matchId, int $teamId): bool
    {
        return MatchResult::where('match_id', $matchId)
            ->where('team_id', $teamId)
            ->exists();
    }

    public function removeTeam(GameMatch $match, int $teamId): void
    {
        DB::transaction(function () use ($match, $teamId): void {
            LiveMatchScore::where('match_id', $match->id)
                ->where('team_id', $teamId)
                ->delete();

            $match->teams()->detach($teamId);
        });
    }

    public function countByOrganizerGroupedByStatus(int $organizerId): array
    {
        $counts = GameMatch::query()
            ->where(function ($query) use ($organizerId): void {
                $query->whereHas(
                    'group.round.stage.tournament',
                    fn ($q) => $q->where('created_by', $organizerId),
                )->orWhereHas(
                    'scrimSession.series',
                    fn ($q) => $q->where('created_by', $organizerId),
                );
            })
            ->selectRaw('status, COUNT(*) as aggregate')
            ->groupBy('status')
            ->toBase()
            ->pluck('aggregate', 'status');

        return [
            MatchStatus::Scheduled->value => (int) ($counts[MatchStatus::Scheduled->value] ?? 0),
            MatchStatus::Live->value      => (int) ($counts[MatchStatus::Live->value] ?? 0),
            MatchStatus::Completed->value => (int) ($counts[MatchStatus::Completed->value] ?? 0),
            MatchStatus::Cancelled->value => (int) ($counts[MatchStatus::Cancelled->value] ?? 0),
        ];
    }

    public function getActionableByOrganizer(int $organizerId, int $limit = 5): Collection
    {
        return GameMatch::with([
            'group.round.stage.tournament:id,name,slug,status,mode',
        ])
            ->withCount('teams')
            ->whereIn('status', [MatchStatus::Live->value, MatchStatus::Scheduled->value])
            ->whereHas(
                'group.round.stage.tournament',
                fn ($q) => $q->where('created_by', $organizerId),
            )
            ->orderByRaw("CASE status WHEN 'live' THEN 0 ELSE 1 END")
            ->orderByRaw('CASE WHEN scheduled_at IS NULL THEN 1 ELSE 0 END')
            ->orderBy('scheduled_at')
            ->orderBy('id')
            ->limit($limit)
            ->get();
    }
}
