<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\Tournament;

use App\Actions\Tournament\CreateStageAction;
use App\DTOs\CreateStageDTO;
use App\Exceptions\IncompleteChildrenException;
use App\Http\Controllers\Controller;
use App\Http\Requests\Tournament\CreateStageRequest;
use App\Http\Requests\Tournament\DeleteStageRequest;
use App\Http\Requests\Tournament\ListStagesRequest;
use App\Http\Requests\Tournament\ShowStageRequest;
use App\Http\Requests\Tournament\UpdateStageRequest;
use App\Http\Resources\Tournament\StageResource;
use App\Models\Tournament;
use App\Repositories\Contracts\StageRepositoryInterface;
use App\Services\Tournament\TournamentCompletionGuardService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Support\Facades\Log;

class StageController extends Controller
{
    public function __construct(
        private readonly CreateStageAction                  $createAction,
        private readonly StageRepositoryInterface           $repository,
        private readonly TournamentCompletionGuardService   $completionGuard,
    ) {}

    /**
     * @group Tournament Stages
     * @authenticated
     *
     * List stages
     *
     * Returns all stages for the given tournament ordered by their display order.
     *
     * @bodyParam tournament_id integer required The tournament ID. Example: 1
     *
     * @response 200 scenario="Success" {
     *   "success": true,
     *   "data": [
     *     {"id": 1, "name": "Group Stage", "stage_type": "league", "order": 1, "status": "pending", "created_at": "2025-07-10T10:00:00.000000Z"},
     *     {"id": 2, "name": "Semi Final",  "stage_type": "semi_final", "order": 2, "status": "pending", "created_at": "2025-07-10T10:00:00.000000Z"}
     *   ]
     * }
     * @response 422 scenario="Validation error" {
     *   "success": false, "message": "The tournament id field is required."
     * }
     */
    public function index(ListStagesRequest $request): AnonymousResourceCollection
    {
        $perPage = (int) $request->validated('per_page', 15);
        $stages  = $this->repository->getByTournament((int) $request->validated('tournament_id'), $perPage);

        return StageResource::collection($stages);
    }

    /**
     * @group Tournament Stages
     * @authenticated
     *
     * Create stage
     *
     * Creates a new stage for the given tournament. Only the tournament organizer can do this.
     * If `order` is not provided, it is auto-assigned as the next available order.
     *
     * @bodyParam tournament_id integer required The tournament ID. Example: 1
     * @bodyParam name string required Stage name (max 100 chars). Example: Group Stage
     * @bodyParam stage_type string required Stage type. Enum: qualifier, league, semi_final, grand_final, knockout, swiss. Example: league
     * @bodyParam order integer optional Display order (auto-assigned if omitted). Example: 1
     *
     * @response 201 scenario="Created" {
     *   "success": true,
     *   "message": "Stage created.",
     *   "data": {
     *     "id": 1,
     *     "name": "Group Stage",
     *     "stage_type": "league",
     *     "order": 1,
     *     "status": "pending",
     *     "created_at": "2025-07-10T10:00:00.000000Z"
     *   }
     * }
     * @response 403 scenario="Not organizer or not your tournament" {
     *   "success": false, "message": "This action is unauthorized."
     * }
     */
    public function store(CreateStageRequest $request): JsonResponse
    {
        $data       = $request->validated();
        $tournament = Tournament::findOrFail($data['tournament_id']);

        if (! isset($data['order'])) {
            $data['order'] = $this->repository->nextOrder($tournament->id);
        }

        $dto   = CreateStageDTO::fromArray($data, $tournament->id);
        $stage = $this->createAction->handle($dto, $tournament);

        return response()->json([
            'success' => true,
            'message' => 'Stage created.',
            'data'    => new StageResource($stage),
        ], 201);
    }

    /**
     * @group Tournament Stages
     * @authenticated
     *
     * Show stage
     *
     * Returns a single stage's existing data for pre-filling the edit form.
     *
     * @bodyParam stage_id integer required The stage ID. Example: 1
     *
     * @response 200 scenario="Success" {
     *   "success": true,
     *   "data": {"id": 1, "name": "Group Stage", "stage_type": "league", "order": 1, "status": "pending", "created_at": "2025-07-10T10:00:00.000000Z"}
     * }
     * @response 404 scenario="Not found" {
     *   "success": false, "message": "No query results for model [Stage]."
     * }
     */
    public function show(ShowStageRequest $request): JsonResponse
    {
        $stage = $this->repository->findById((int) $request->validated('stage_id'));

        return response()->json([
            'success' => true,
            'data'    => new StageResource($stage),
        ]);
    }

    /**
     * @group Tournament Stages
     * @authenticated
     *
     * Update stage
     *
     * Updates an existing stage. Only the tournament organizer can do this.
     *
     * @bodyParam stage_id integer required The stage ID. Example: 1
     * @bodyParam name string optional Stage name (max 100 chars). Example: Grand Final
     * @bodyParam stage_type string optional Stage type. Enum: qualifier, league, semi_final, grand_final, knockout, swiss. Example: grand_final
     * @bodyParam order integer optional Display order. Example: 2
     *
     * @response 200 scenario="Success" {
     *   "success": true,
     *   "message": "Stage updated.",
     *   "data": {"id": 1, "name": "Grand Final", "stage_type": "grand_final", "order": 2, "status": "pending", "created_at": "2025-07-10T10:00:00.000000Z"}
     * }
     * @response 403 scenario="Not organizer" {
     *   "success": false, "message": "This action is unauthorized."
     * }
     */
    public function update(UpdateStageRequest $request): JsonResponse
    {
        $data  = $request->validated();
        $stage = $this->repository->findById((int) $data['stage_id']);

        unset($data['stage_id']);

        try {
            $this->completionGuard->assertCanCompleteStage($stage, $data['status'] ?? null);
        } catch (IncompleteChildrenException $e) {
            return response()->json([
                'success' => false,
                'message' => $e->getMessage(),
                'meta'    => [
                    'parent_type'      => $e->parentType,
                    'child_type'       => $e->childType,
                    'incomplete_count' => $e->incompleteCount,
                    'incomplete_names' => $e->incompleteNames,
                ],
            ], 422);
        }

        $updated = $this->repository->update($stage, $data);

        return response()->json([
            'success' => true,
            'message' => 'Stage updated.',
            'data'    => new StageResource($updated),
        ]);
    }

    /**
     * @group Tournament Stages
     * @authenticated
     *
     * Delete stage
     *
     * Deletes a stage. Only the tournament organizer can do this.
     *
     * @bodyParam stage_id integer required The stage ID. Example: 1
     *
     * @response 200 scenario="Success" {
     *   "success": true,
     *   "message": "Stage deleted."
     * }
     * @response 403 scenario="Not organizer" {
     *   "success": false, "message": "This action is unauthorized."
     * }
     */
    public function destroy(DeleteStageRequest $request): JsonResponse
    {
        $stage = $this->repository->findById((int) $request->validated('stage_id'));

        $this->repository->delete($stage);

        return response()->json([
            'success' => true,
            'message' => 'Stage deleted.',
        ]);
    }
}
