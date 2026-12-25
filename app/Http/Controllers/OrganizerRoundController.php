<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Actions\Tournament\CreateRoundAction;
use App\DTOs\CreateRoundDTO;
use App\Exceptions\IncompleteChildrenException;
use App\Exceptions\PlanQuotaException;
use App\Http\Requests\Tournament\CreateRoundRequest;
use App\Http\Requests\Tournament\DeleteRoundRequest;
use App\Http\Requests\Tournament\UpdateRoundRequest;
use App\Repositories\Contracts\RoundRepositoryInterface;
use App\Repositories\Contracts\StageRepositoryInterface;
use App\Services\LeaderboardService;
use App\Services\Tournament\TournamentCompletionGuardService;
use Illuminate\Http\RedirectResponse;

class OrganizerRoundController extends Controller
{
    public function __construct(
        private readonly CreateRoundAction $createAction,
        private readonly RoundRepositoryInterface $roundRepository,
        private readonly StageRepositoryInterface $stageRepository,
        private readonly LeaderboardService $leaderboardService,
        private readonly TournamentCompletionGuardService $completionGuard,
    ) {}

    /**
     * Store a newly created round in storage.
     */
    public function store(CreateRoundRequest $request): RedirectResponse
    {
        $data = $request->validated();
        $stage = $this->stageRepository->findById((int) $data['stage_id']);
        $stage->loadMissing('tournament');

        if (! isset($data['round_number'])) {
            $data['round_number'] = $this->roundRepository->nextRoundNumber($stage->id);
        }

        $dto = CreateRoundDTO::fromArray($data, $stage->id);

        try {
            $round = $this->createAction->handle($dto, $stage);
        } catch (PlanQuotaException $e) {
            return back()->with('error', $e->getMessage())->with('upgrade_required', true);
        }

        return back()->with('success', "Round '{$round->name}' added to {$stage->name}!");
    }

    /**
     * Update the specified round in storage.
     */
    public function update(UpdateRoundRequest $request): RedirectResponse
    {
        $data = $request->validated();
        $round = $this->roundRepository->findById((int) $data['round_id']);
        $round->loadMissing('stage');

        unset($data['round_id']);

        try {
            $this->completionGuard->assertCanCompleteRound($round, $data['status'] ?? null);
        } catch (IncompleteChildrenException $e) {
            return back()->with('error', $e->getMessage());
        }

        $updated = $this->roundRepository->update($round, $data);

        return back()->with('success', "Round '{$updated->name}' updated successfully!");
    }

    /**
     * Remove the specified round from storage.
     */
    public function destroy(DeleteRoundRequest $request): RedirectResponse
    {
        $round = $this->roundRepository->findById((int) $request->validated('round_id'));
        $round->loadMissing('stage.tournament');

        $stageId      = (int) $round->stage_id;
        $tournamentId = (int) $round->stage->tournament_id;

        $this->roundRepository->delete($round);

        $this->leaderboardService->recalculateFromStage($stageId, $tournamentId);

        return back()->with('success', 'Round removed successfully.');
    }
}
