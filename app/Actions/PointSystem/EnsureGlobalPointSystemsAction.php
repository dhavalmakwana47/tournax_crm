<?php

declare(strict_types=1);

namespace App\Actions\PointSystem;

use App\DTOs\CreatePointSystemDTO;
use App\Models\PointSystem;
use App\Repositories\Contracts\PointSystemRepositoryInterface;
use Illuminate\Database\Eloquent\Collection;

class EnsureGlobalPointSystemsAction
{
    public function __construct(
        private readonly PointSystemRepositoryInterface $repository,
    ) {}

    /**
     * Ensure selectable global (template) point systems exist.
     *
     * @return Collection<int, PointSystem>
     */
    public function handle(): Collection
    {
        $existing = $this->repository->getGlobalDefaults();

        if ($existing->isNotEmpty()) {
            if (! $existing->contains(fn (PointSystem $ps): bool => (bool) $ps->is_default)) {
                $first = $existing->first();
                $first?->update(['is_default' => true]);
                $existing = $this->repository->getGlobalDefaults();
            }

            return $existing;
        }

        $this->repository->create(new CreatePointSystemDTO(
            groupId: null,
            name: 'Standard 10-Point System',
            code: 'standard_10_point',
            killPoint: 1.0,
            description: 'Default match scoring (1 pt per kill + placement points)',
            isDefault: true,
            status: true,
            rules: $this->standardRules(),
        ));

        $this->repository->create(new CreatePointSystemDTO(
            groupId: null,
            name: 'PMGC Standard System',
            code: 'pmgc_standard',
            killPoint: 1.0,
            description: 'PMGC-style placement points + 1 kill point',
            isDefault: false,
            status: true,
            rules: $this->pmgcRules(),
        ));

        return $this->repository->getGlobalDefaults();
    }

    /**
     * @return array<int, array{placement: int, placement_points: float}>
     */
    private function standardRules(): array
    {
        return [
            ['placement' => 1, 'placement_points' => 10.0],
            ['placement' => 2, 'placement_points' => 6.0],
            ['placement' => 3, 'placement_points' => 5.0],
            ['placement' => 4, 'placement_points' => 4.0],
            ['placement' => 5, 'placement_points' => 3.0],
            ['placement' => 6, 'placement_points' => 2.0],
            ['placement' => 7, 'placement_points' => 1.0],
            ['placement' => 8, 'placement_points' => 1.0],
        ];
    }

    /**
     * @return array<int, array{placement: int, placement_points: float}>
     */
    private function pmgcRules(): array
    {
        return [
            ['placement' => 1, 'placement_points' => 10.0],
            ['placement' => 2, 'placement_points' => 6.0],
            ['placement' => 3, 'placement_points' => 5.0],
            ['placement' => 4, 'placement_points' => 4.0],
            ['placement' => 5, 'placement_points' => 3.0],
            ['placement' => 6, 'placement_points' => 2.0],
            ['placement' => 7, 'placement_points' => 1.0],
            ['placement' => 8, 'placement_points' => 1.0],
            ['placement' => 9, 'placement_points' => 0.0],
            ['placement' => 10, 'placement_points' => 0.0],
            ['placement' => 11, 'placement_points' => 0.0],
            ['placement' => 12, 'placement_points' => 0.0],
            ['placement' => 13, 'placement_points' => 0.0],
            ['placement' => 14, 'placement_points' => 0.0],
            ['placement' => 15, 'placement_points' => 0.0],
            ['placement' => 16, 'placement_points' => 0.0],
        ];
    }
}
