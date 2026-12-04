<?php

declare(strict_types=1);

namespace App\Actions\Tournament;

use App\DTOs\CreateStageDTO;
use App\Models\Stage;
use App\Models\Tournament;
use App\Repositories\Contracts\StageRepositoryInterface;
use App\Services\PlanQuotaService;

class CreateStageAction
{
    public function __construct(
        private readonly StageRepositoryInterface $repository,
        private readonly ?PlanQuotaService $planQuotaService = null,
    ) {}

    public function handle(CreateStageDTO $dto, Tournament $tournament): Stage
    {
        $this->planQuotaService?->assertCanAddStage((int) $tournament->created_by, (int) $tournament->id);

        return $this->repository->create($dto);
    }
}
