<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Actions\Tournament\SaveWebPointSystemAction;
use App\Exceptions\PlanQuotaException;
use App\Exceptions\PointSystemException;
use App\Http\Requests\Tournament\DeletePointSystemRequest;
use App\Http\Requests\Tournament\StoreWebPointSystemRequest;
use App\Http\Requests\Tournament\UpdatePointSystemRequest;
use App\Repositories\Contracts\PointSystemRepositoryInterface;
use App\Services\PlanQuotaService;
use App\Services\PointSystemService;
use Illuminate\Http\RedirectResponse;

class OrganizerPointSystemController extends Controller
{
    public function __construct(
        private readonly SaveWebPointSystemAction $saveAction,
        private readonly PointSystemRepositoryInterface $repository,
        private readonly PointSystemService $service,
        private readonly PlanQuotaService $planQuotaService,
    ) {}

    /**
     * Store a point system for a lobby group or all groups in a round.
     */
    public function store(StoreWebPointSystemRequest $request): RedirectResponse
    {
        try {
            $result = $this->saveAction->handle($request->validated());
        } catch (PlanQuotaException $e) {
            return back()->with('error', $e->getMessage())->with('upgrade_required', true);
        } catch (PointSystemException $e) {
            return back()->with('error', $e->getMessage());
        }

        $message = $result['created'] > 1
            ? "Point system applied to {$result['created']} lobby groups!"
            : 'Point system created successfully!';

        return redirect()
            ->route('organizer.tournaments.show', $result['tournament_id'])
            ->with('success', $message);
    }

    /**
     * Update an existing group point system and its placement rules.
     */
    public function update(UpdatePointSystemRequest $request): RedirectResponse
    {
        $data = $request->validated();
        $pointSystem = $this->repository->findById((int) $data['point_system_id']);
        $pointSystem->loadMissing('group.round.stage.tournament');

        try {
            $this->planQuotaService->assertFeatureEnabled(
                (int) $pointSystem->group->round->stage->tournament->created_by,
                'allow_custom_point_system',
                'Customizing point systems',
            );
        } catch (PlanQuotaException $e) {
            return back()->with('error', $e->getMessage())->with('upgrade_required', true);
        }

        unset($data['point_system_id']);

        $updated = $this->service->update($pointSystem, $data);
        $tournamentId = (int) $pointSystem->group->round->stage->tournament_id;

        return redirect()
            ->route('organizer.tournaments.show', $tournamentId)
            ->with('success', "Point system '{$updated->name}' updated!");
    }

    /**
     * Point systems are required for all matches and cannot be deleted.
     */
    public function destroy(DeletePointSystemRequest $request): RedirectResponse
    {
        return back()->with('error', 'Point system is required for all matches and cannot be deleted. You can modify it instead.');
    }
}

