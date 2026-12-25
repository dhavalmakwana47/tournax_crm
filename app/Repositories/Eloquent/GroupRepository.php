<?php

declare(strict_types=1);

namespace App\Repositories\Eloquent;

use App\DTOs\CreateGroupDTO;
use App\Enums\GroupStatus;
use App\Models\GameMatch;
use App\Models\Group;
use App\Models\LiveMatchScore;
use App\Repositories\Contracts\GroupRepositoryInterface;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\DB;

class GroupRepository implements GroupRepositoryInterface
{
    public function create(CreateGroupDTO $dto): Group
    {
        return Group::create([
            'round_id' => $dto->roundId,
            'name' => $dto->name,
            'display_order' => $dto->displayOrder,
            'status' => $dto->status,
        ]);
    }

    public function nextDisplayOrder(int $roundId): int
    {
        return (int) Group::where('round_id', $roundId)->max('display_order') + 1;
    }

    public function getByRound(int $roundId, int $perPage = 15): LengthAwarePaginator
    {
        return Group::with('teams')
            ->where('round_id', $roundId)
            ->orderBy('display_order')
            ->paginate($perPage);
    }

    public function findById(int $groupId): Group
    {
        return Group::with('teams')->findOrFail($groupId);
    }

    public function update(Group $group, array $data): Group
    {
        return DB::transaction(function () use ($group, $data): Group {
            $group->update($data);

            if (TournamentHierarchyCompletion::matchesStatus($data['status'] ?? null, GroupStatus::Completed)) {
                app(TournamentHierarchyCompletion::class)->completeGroupChildren((int) $group->id);
            }

            return $group->fresh()->load('teams');
        });
    }

    public function delete(Group $group): void
    {
        $group->delete();
    }

    public function addTeam(Group $group, int $teamId, ?int $seed): void
    {
        $group->teams()->syncWithoutDetaching([
            $teamId => [
                'seed' => $seed,
                'joined_at' => now(),
            ],
        ]);
    }

    public function updateTeamSeed(Group $group, int $teamId, int $seed): void
    {
        $group->teams()->updateExistingPivot($teamId, [
            'seed' => $seed,
        ]);
    }

    public function hasTeam(Group $group, int $teamId): bool
    {
        return $group->teams()->where('team_id', $teamId)->exists();
    }

    public function hasMatchResultsForTeam(int $groupId, int $teamId): bool
    {
        return DB::table('match_results')
            ->join('matches', 'matches.id', '=', 'match_results.match_id')
            ->where('matches.group_id', $groupId)
            ->where('match_results.team_id', $teamId)
            ->exists();
    }

    public function hasMatchResults(int $groupId): bool
    {
        return DB::table('match_results')
            ->join('matches', 'matches.id', '=', 'match_results.match_id')
            ->where('matches.group_id', $groupId)
            ->exists();
    }

    public function removeTeam(Group $group, int $teamId): void
    {
        DB::transaction(function () use ($group, $teamId): void {
            $matchIds = GameMatch::where('group_id', $group->id)->pluck('id');

            if ($matchIds->isNotEmpty()) {
                LiveMatchScore::whereIn('match_id', $matchIds)
                    ->where('team_id', $teamId)
                    ->delete();

                DB::table('match_team')
                    ->whereIn('match_id', $matchIds)
                    ->where('team_id', $teamId)
                    ->delete();
            }

            $group->teams()->detach($teamId);
        });
    }

    public function clearTeams(Group $group): int
    {
        return DB::transaction(function () use ($group): int {
            $matchIds = GameMatch::where('group_id', $group->id)->pluck('id');

            if ($matchIds->isNotEmpty()) {
                LiveMatchScore::whereIn('match_id', $matchIds)->delete();
                DB::table('match_team')->whereIn('match_id', $matchIds)->delete();
            }

            return $group->teams()->detach();
        });
    }

    public function firstAssignmentsByTeamForTournament(int $tournamentId): array
    {
        $rows = DB::table('group_team')
            ->join('groups', 'groups.id', '=', 'group_team.group_id')
            ->join('rounds', 'rounds.id', '=', 'groups.round_id')
            ->join('stages', 'stages.id', '=', 'rounds.stage_id')
            ->where('stages.tournament_id', $tournamentId)
            ->orderBy('stages.order')
            ->orderBy('rounds.round_number')
            ->orderBy('groups.display_order')
            ->orderBy('group_team.seed')
            ->get([
                'group_team.team_id',
                'groups.name as group_name',
                'stages.order as stage_order',
                'rounds.round_number',
                'group_team.seed',
            ]);

        $map = [];
        foreach ($rows as $row) {
            $teamId = (int) $row->team_id;
            if (isset($map[$teamId])) {
                continue;
            }

            $map[$teamId] = [
                'group_name' => (string) $row->group_name,
                'stage_order' => (int) $row->stage_order,
                'round_number' => (int) $row->round_number,
                'seed' => $row->seed !== null ? (int) $row->seed : null,
            ];
        }

        return $map;
    }
}
