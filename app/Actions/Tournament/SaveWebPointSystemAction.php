<?php

declare(strict_types=1);

namespace App\Actions\Tournament;

use App\DTOs\CreatePointSystemDTO;
use App\Exceptions\PointSystemException;
use App\Repositories\Contracts\GroupRepositoryInterface;
use App\Repositories\Contracts\PointSystemRepositoryInterface;
use App\Repositories\Contracts\RoundRepositoryInterface;
use App\Services\PlanQuotaService;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class SaveWebPointSystemAction
{
    public function __construct(
        private readonly PointSystemRepositoryInterface $repository,
        private readonly GroupRepositoryInterface $groupRepository,
        private readonly RoundRepositoryInterface $roundRepository,
        private readonly ?PlanQuotaService $planQuotaService = null,
    ) {}

    /**
     * @return array{created: int, tournament_id: int}
     */
    public function handle(array $data): array
    {
        [$groups, $tournamentId, $organizerId] = $this->resolveTargetGroups($data);

        $this->planQuotaService?->assertFeatureEnabled(
            $organizerId,
            'allow_custom_point_system',
            'Customizing point systems',
        );

        if ($groups->isEmpty()) {
            throw new PointSystemException('No lobby groups found in the selected round.', 400);
        }

        $baseCode = ! empty($data['code'])
            ? Str::slug((string) $data['code'], '_')
            : Str::slug((string) $data['name'], '_');

        $saved = 0;

        DB::transaction(function () use ($data, $groups, $baseCode, &$saved): void {
            $code = $baseCode !== '' ? $baseCode : 'custom_points';

            foreach ($groups as $group) {
                $existing = $this->repository->findByGroup((int) $group->id);

                if ($existing !== null) {
                    $this->repository->update($existing, [
                        'name'        => $data['name'],
                        'code'        => $code,
                        'kill_point'  => $data['kill_point'],
                        'description' => $data['description'] ?? null,
                        'status'      => true,
                        'rules'       => $data['rules'],
                    ]);
                } else {
                    $dto = CreatePointSystemDTO::fromArray([
                        'name'        => $data['name'],
                        'code'        => $code,
                        'kill_point'  => $data['kill_point'],
                        'description' => $data['description'] ?? null,
                        'is_default'  => false,
                        'status'      => true,
                        'rules'       => $data['rules'],
                    ], (int) $group->id);

                    $this->repository->create($dto);
                }

                $saved++;
            }
        });

        return [
            'created'       => $saved,
            'tournament_id' => $tournamentId,
        ];
    }

    /**
     * @return array{0: Collection<int, \App\Models\Group>, 1: int, 2: int}
     */
    private function resolveTargetGroups(array $data): array
    {
        if (! empty($data['group_id'])) {
            $group = $this->groupRepository->findById((int) $data['group_id']);
            $group->loadMissing('round.stage.tournament');

            return [
                collect([$group]),
                (int) $group->round->stage->tournament_id,
                (int) $group->round->stage->tournament->created_by,
            ];
        }

        $round = $this->roundRepository->findById((int) $data['round_id']);
        $round->loadMissing('stage.tournament', 'groups');

        return [
            $round->groups->sortBy('display_order')->values(),
            (int) $round->stage->tournament_id,
            (int) $round->stage->tournament->created_by,
        ];
    }
}

