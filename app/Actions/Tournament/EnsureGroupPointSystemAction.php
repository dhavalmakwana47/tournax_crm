<?php

declare(strict_types=1);

namespace App\Actions\Tournament;

use App\DTOs\CreatePointSystemDTO;
use App\Models\Group;
use App\Models\PointSystem;
use App\Repositories\Contracts\PointSystemRepositoryInterface;

class EnsureGroupPointSystemAction
{
    public function __construct(
        private readonly PointSystemRepositoryInterface $repository,
    ) {}

    public function handle(Group $group): PointSystem
    {
        $existing = $this->repository->findByGroup((int) $group->id);

        if ($existing !== null) {
            return $existing;
        }

        $globalDefault = $this->repository->getGlobalDefaults()->first();

        if ($globalDefault !== null) {
            $rules = $globalDefault->rules
                ->map(fn ($rule): array => [
                    'placement'        => (int) $rule->placement,
                    'placement_points' => (float) $rule->placement_points,
                ])
                ->all();

            $dto = new CreatePointSystemDTO(
                groupId:     (int) $group->id,
                name:        $globalDefault->name,
                code:        $globalDefault->code,
                killPoint:   (float) $globalDefault->kill_point,
                description: $globalDefault->description,
                isDefault:   false,
                status:      true,
                rules:       $rules !== [] ? $rules : $this->defaultRules(),
            );

            return $this->repository->create($dto);
        }

        $dto = new CreatePointSystemDTO(
            groupId:     (int) $group->id,
            name:        'Standard 10-Point System',
            code:        'standard_10_point',
            killPoint:   1.0,
            description: 'Default match scoring (1 pt per kill + placement points)',
            isDefault:   false,
            status:      true,
            rules:       $this->defaultRules(),
        );

        return $this->repository->create($dto);
    }

    /**
     * @return array<int, array{placement: int, placement_points: float}>
     */
    private function defaultRules(): array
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
}

