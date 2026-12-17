<?php

declare(strict_types=1);

namespace App\Actions\Tournament;

use App\DTOs\CreateMatchDTO;
use App\Models\GameMatch;
use App\Models\Group;
use App\Repositories\Contracts\MatchRepositoryInterface;
use Illuminate\Support\Facades\DB;

class CreateMatchAction
{
    public function __construct(
        private readonly MatchRepositoryInterface $repository,
        private readonly EnsureGroupPointSystemAction $ensurePointSystemAction,
    ) {}

    public function handle(CreateMatchDTO $dto, Group $group): GameMatch
    {
        return DB::transaction(function () use ($dto, $group): GameMatch {
            $match = $this->repository->create($dto);
            $match->syncLinkedGroups([(int) $group->id], (int) $group->id);
            $this->ensurePointSystemAction->handle($group);

            return $match->fresh(['teams', 'groups']);
        });
    }
}
