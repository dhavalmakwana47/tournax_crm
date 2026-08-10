<?php

declare(strict_types=1);

namespace App\Services;

use App\DTOs\CreatePointSystemDTO;
use App\Exceptions\PointSystemException;
use App\Models\GameMatch;
use App\Models\MatchResult;
use App\Models\PointSystem;
use App\Repositories\Contracts\PointSystemRepositoryInterface;

class PointSystemService
{
    public function __construct(
        private readonly PointSystemRepositoryInterface $repository,
    ) {}

    public function create(CreatePointSystemDTO $dto): PointSystem
    {
        return $this->repository->create($dto);
    }

    public function update(PointSystem $pointSystem, array $data): PointSystem
    {
        return $this->repository->update($pointSystem, $data);
    }

    public function delete(PointSystem $pointSystem): void
    {
        if ($this->isInUse($pointSystem)) {
            throw new PointSystemException(
                'This point system cannot be deleted because match results have been generated using it.',
                422,
                true,
            );
        }

        $this->repository->delete($pointSystem);
    }

    private function isInUse(PointSystem $pointSystem): bool
    {
        if ($pointSystem->group_id) {
            return GameMatch::where('group_id', $pointSystem->group_id)
                ->whereHas('results')
                ->exists();
        }

        // Default/global point system: in use if any match result exists
        // that was processed without a group-specific point system
        return $pointSystem->is_default && MatchResult::exists();
    }
}
