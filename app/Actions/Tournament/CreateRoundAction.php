<?php

declare(strict_types=1);

namespace App\Actions\Tournament;

use App\DTOs\CreateRoundDTO;
use App\Models\Round;
use App\Models\Stage;
use App\Repositories\Contracts\RoundRepositoryInterface;
use App\Services\PlanQuotaService;

class CreateRoundAction
{
    public function __construct(
        private readonly RoundRepositoryInterface $repository,
        private readonly ?PlanQuotaService $planQuotaService = null,
    ) {}

    public function handle(CreateRoundDTO $dto, Stage $stage): Round
    {
        $stage->loadMissing('tournament');
        $this->planQuotaService?->assertCanAddRound(
            (int) $stage->tournament->created_by,
            (int) $stage->tournament_id,
        );

        return $this->repository->create($dto);
    }
}
