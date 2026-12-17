<?php

declare(strict_types=1);

namespace App\Actions\Tournament;

use App\DTOs\CreateMatchDTO;
use App\DTOs\GenerateMatchesDTO;
use App\Enums\MatchStatus;
use App\Exceptions\GroupException;
use App\Repositories\Contracts\GroupRepositoryInterface;
use App\Repositories\Contracts\MatchRepositoryInterface;
use App\Repositories\Contracts\RoundRepositoryInterface;
use App\Services\PlanQuotaService;
use DateInterval;
use DateTimeImmutable;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

class GenerateMatchesAction
{
    public function __construct(
        private readonly MatchRepositoryInterface $matchRepository,
        private readonly GroupRepositoryInterface $groupRepository,
        private readonly RoundRepositoryInterface $roundRepository,
        private readonly EnsureGroupPointSystemAction $ensurePointSystemAction,
        private readonly PlanQuotaService $planQuotaService,
    ) {}

    /**
     * @return array{created: int, tournament_id: int}
     */
    public function handle(GenerateMatchesDTO $dto): array
    {
        [$groups, $tournamentId, $organizerId] = $this->resolveTargetGroups($dto);

        $this->planQuotaService->assertFeatureEnabled(
            $organizerId,
            'allow_auto_generate',
            'Bulk match scheduling',
        );

        if ($groups->isEmpty()) {
            throw new GroupException('No lobby groups found to schedule matches for.', 400);
        }

        $created = 0;

        DB::transaction(function () use ($dto, $groups, &$created): void {
            $mapCount = count($dto->maps);

            foreach ($groups as $group) {
                $this->ensurePointSystemAction->handle($group);
                $nextNumber = $this->matchRepository->nextMatchNumber($group->id);

                for ($i = 0; $i < $dto->count; $i++) {
                    $matchNumber = $nextNumber + $i;
                    $scheduledAt = $this->computeScheduledAt($dto->startAt, $i * $dto->intervalMinutes);

                    $matchDto = new CreateMatchDTO(
                        groupId:     $group->id,
                        matchNumber: $matchNumber,
                        name:        "Match {$matchNumber}",
                        map:         $dto->maps[$i % $mapCount],
                        scheduledAt: $scheduledAt,
                        status:      MatchStatus::Scheduled,
                    );

                    $match = $this->matchRepository->create($matchDto);
                    $match->syncLinkedGroups([(int) $group->id], (int) $group->id);
                    $created++;
                }
            }
        });

        return [
            'created'       => $created,
            'tournament_id' => $tournamentId,
        ];
    }

    /**
     * @return array{0: Collection<int, \App\Models\Group>, 1: int, 2: int}
     */
    private function resolveTargetGroups(GenerateMatchesDTO $dto): array
    {
        if ($dto->groupId !== null) {
            $group = $this->groupRepository->findById($dto->groupId);
            $group->loadMissing('round.stage.tournament');

            return [
                collect([$group]),
                (int) $group->round->stage->tournament_id,
                (int) $group->round->stage->tournament->created_by,
            ];
        }

        $round = $this->roundRepository->findById((int) $dto->roundId);
        $round->loadMissing('stage.tournament', 'groups');

        return [
            $round->groups->sortBy('display_order')->values(),
            (int) $round->stage->tournament_id,
            (int) $round->stage->tournament->created_by,
        ];
    }

    private function computeScheduledAt(?\DateTimeInterface $startAt, int $offsetMinutes): ?DateTimeImmutable
    {
        if ($startAt === null) {
            return null;
        }

        $base = DateTimeImmutable::createFromInterface($startAt);

        return $offsetMinutes > 0
            ? $base->add(new DateInterval("PT{$offsetMinutes}M"))
            : $base;
    }
}

