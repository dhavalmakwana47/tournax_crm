<?php

declare(strict_types=1);

namespace App\Actions\Tournament;

use App\DTOs\ResetGroupSeedingDTO;
use App\Exceptions\GroupException;
use App\Repositories\Contracts\GroupRepositoryInterface;

class ResetGroupSeedingAction
{
    public function __construct(
        private readonly GroupRepositoryInterface $groupRepository,
    ) {}

    /**
     * @return array{removed: int, tournament_id: int, group_name: string}
     *
     * @throws GroupException
     */
    public function handle(ResetGroupSeedingDTO $dto): array
    {
        $group = $this->groupRepository->findById($dto->groupId);
        $group->loadMissing('round.stage');

        $tournamentId = (int) $group->round->stage->tournament_id;

        if ($group->teams->isEmpty()) {
            return [
                'removed'       => 0,
                'tournament_id' => $tournamentId,
                'group_name'    => $group->name,
            ];
        }

        if ($this->groupRepository->hasMatchResults((int) $group->id)) {
            throw new GroupException(
                "Cannot reset seeding for '{$group->name}' because recorded match results already exist. Reset match results first.",
                400,
            );
        }

        $removed = $this->groupRepository->clearTeams($group);

        return [
            'removed'       => $removed,
            'tournament_id' => $tournamentId,
            'group_name'    => $group->name,
        ];
    }
}

