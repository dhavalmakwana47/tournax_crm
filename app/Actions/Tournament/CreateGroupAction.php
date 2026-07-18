<?php

declare(strict_types=1);

namespace App\Actions\Tournament;

use App\DTOs\CreateGroupDTO;
use App\Exceptions\GroupException;
use App\Models\Group;
use App\Models\Round;
use App\Repositories\Contracts\GroupRepositoryInterface;

class CreateGroupAction
{
    public function __construct(
        private readonly GroupRepositoryInterface $repository,
    ) {}

    public function handle(CreateGroupDTO $dto, Round $round): Group
    {
        $round->loadCount('groups');
        if ($round->groups_count >= $round->number_of_groups) {
            throw new GroupException('Maximum group limit reached for this round.', 400);
        }

        return $this->repository->create($dto);
    }
}
