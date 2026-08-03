<?php

declare(strict_types=1);

namespace App\Repositories\Eloquent;

use App\DTOs\CreateGroupDTO;
use App\Models\Group;
use App\Repositories\Contracts\GroupRepositoryInterface;
use Illuminate\Pagination\LengthAwarePaginator;

class GroupRepository implements GroupRepositoryInterface
{
    public function create(CreateGroupDTO $dto): Group
    {
        return Group::create([
            'round_id'      => $dto->roundId,
            'name'          => $dto->name,
            'display_order' => $dto->displayOrder,
            'status'        => $dto->status,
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
        $group->update($data);

        return $group->fresh()->load('teams');
    }

    public function delete(Group $group): void
    {
        $group->delete();
    }

    public function addTeam(Group $group, int $teamId, ?int $seed): void
    {
        $group->teams()->syncWithoutDetaching([
            $teamId => [
                'seed'      => $seed,
                'joined_at' => now(),
            ],
        ]);
    }

    public function removeTeam(Group $group, int $teamId): void
    {
        $group->teams()->detach($teamId);
    }
}
