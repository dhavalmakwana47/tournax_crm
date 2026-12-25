<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Actions\Tournament\CreateStageAction;
use App\DTOs\CreateStageDTO;
use App\Exceptions\IncompleteChildrenException;
use App\Exceptions\PlanQuotaException;
use App\Http\Requests\Tournament\CreateStageRequest;
use App\Http\Requests\Tournament\DeleteStageRequest;
use App\Http\Requests\Tournament\UpdateStageRequest;
use App\Repositories\Contracts\StageRepositoryInterface;
use App\Repositories\Contracts\TournamentRepositoryInterface;
use App\Services\LeaderboardService;
use App\Services\Tournament\TournamentCompletionGuardService;
use Illuminate\Http\RedirectResponse;

class OrganizerStageController extends Controller
{
    public function __construct(
        private readonly CreateStageAction $createAction,
        private readonly StageRepositoryInterface $stageRepository,
        private readonly TournamentRepositoryInterface $tournamentRepository,
        private readonly LeaderboardService $leaderboardService,
        private readonly TournamentCompletionGuardService $completionGuard,
    ) {}

    /**
     * Store a newly created stage in storage.
     */
    public function store(CreateStageRequest $request): RedirectResponse
    {
        $data = $request->validated();
        $tournament = $this->tournamentRepository->findById((int) $data['tournament_id']);

        if (! isset($data['order'])) {
            $data['order'] = $this->stageRepository->nextOrder($tournament->id);
        }

        $dto = CreateStageDTO::fromArray($data, $tournament->id);

        try {
            $stage = $this->createAction->handle($dto, $tournament);
        } catch (PlanQuotaException $e) {
            return back()->with('error', $e->getMessage())->with('upgrade_required', true);
        }

        return back()->with('success', "Stage '{$stage->name}' created successfully!");
    }

    /**
     * Update the specified stage in storage.
     */
    public function update(UpdateStageRequest $request): RedirectResponse
    {
        $data = $request->validated();
        $stage = $this->stageRepository->findById((int) $data['stage_id']);

        unset($data['stage_id']);

        try {
            $this->completionGuard->assertCanCompleteStage($stage, $data['status'] ?? null);
        } catch (IncompleteChildrenException $e) {
            return back()->with('error', $e->getMessage());
        }

        $updated = $this->stageRepository->update($stage, $data);

        return back()->with('success', "Stage '{$updated->name}' updated successfully!");
    }

    /**
     * Remove the specified stage from storage.
     */
    public function destroy(DeleteStageRequest $request): RedirectResponse
    {
        $stage = $this->stageRepository->findById((int) $request->validated('stage_id'));
        $tournamentId = (int) $stage->tournament_id;

        $this->stageRepository->delete($stage);

        $this->leaderboardService->recalculateTournament($tournamentId);

        return back()->with('success', 'Stage removed successfully.');
    }
}
