<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Actions\Tournament\AutoDistributeTeamsAction;
use App\Actions\Tournament\BulkAssignGroupTeamsAction;
use App\DTOs\AutoDistributeTeamsDTO;
use App\DTOs\BulkAssignGroupTeamsDTO;
use App\Exceptions\GroupException;
use App\Exceptions\PlanQuotaException;
use App\Http\Requests\Tournament\AutoDistributeTeamsRequest;
use App\Http\Requests\Tournament\BulkAssignGroupTeamsRequest;
use Illuminate\Http\RedirectResponse;

class OrganizerSeedingController extends Controller
{
    public function __construct(
        private readonly BulkAssignGroupTeamsAction $bulkAssignAction,
        private readonly AutoDistributeTeamsAction $autoDistributeAction,
    ) {}

    /**
     * Bulk-assign selected squads into a single lobby group.
     */
    public function bulkAssign(BulkAssignGroupTeamsRequest $request): RedirectResponse
    {
        $dto = BulkAssignGroupTeamsDTO::fromArray($request->validated());

        try {
            $result = $this->bulkAssignAction->handle($dto);
        } catch (PlanQuotaException $e) {
            return back()->with('error', $e->getMessage())->with('upgrade_required', true);
        }

        $message = $result['assigned'] > 0
            ? "{$result['assigned']} squad(s) assigned to {$result['group_name']}!"
            : "Selected squads are already assigned to {$result['group_name']}.";

        return redirect()
            ->route('organizer.tournaments.show', $result['tournament_id'])
            ->with('success', $message);
    }

    /**
     * Evenly or randomly distribute unassigned tournament squads across a round's groups.
     */
    public function autoDistribute(AutoDistributeTeamsRequest $request): RedirectResponse
    {
        $dto = AutoDistributeTeamsDTO::fromArray($request->validated());

        try {
            $result = $this->autoDistributeAction->handle($dto);
        } catch (PlanQuotaException $e) {
            return back()->with('error', $e->getMessage())->with('upgrade_required', true);
        } catch (GroupException $e) {
            return back()->with('error', $e->getMessage());
        }

        $message = $result['assigned'] > 0
            ? "{$result['assigned']} unassigned squad(s) distributed across {$result['round_name']} lobbies!"
            : "All registered squads are already assigned in {$result['round_name']}.";

        return redirect()
            ->route('organizer.tournaments.show', $result['tournament_id'])
            ->with('success', $message);
    }
}

