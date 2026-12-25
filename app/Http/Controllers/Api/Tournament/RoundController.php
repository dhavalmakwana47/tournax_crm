<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\Tournament;

use App\Actions\Tournament\CreateRoundAction;
use App\DTOs\CreateRoundDTO;
use App\Exceptions\IncompleteChildrenException;
use App\Http\Controllers\Controller;
use App\Http\Requests\Tournament\CreateRoundRequest;
use App\Http\Requests\Tournament\DeleteRoundRequest;
use App\Http\Requests\Tournament\ListRoundsRequest;
use App\Http\Requests\Tournament\ShowRoundRequest;
use App\Http\Requests\Tournament\UpdateRoundRequest;
use App\Http\Resources\Tournament\RoundResource;
use App\Models\Stage;
use App\Repositories\Contracts\RoundRepositoryInterface;
use App\Services\Tournament\TournamentCompletionGuardService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Support\Facades\Log;

class RoundController extends Controller
{
    public function __construct(
        private readonly CreateRoundAction                  $createAction,
        private readonly RoundRepositoryInterface           $repository,
        private readonly TournamentCompletionGuardService   $completionGuard,
    ) {}

    /**
     * @group Tournament Rounds
     * @authenticated
     *
     * List rounds
     *
     * Returns all rounds for the given stage ordered by their round number.
     *
     * @bodyParam stage_id integer required The stage ID. Example: 1
     *
     * @response 200 scenario="Success" {
     *   "success": true,
     *   "data": [
     *     {"id": 1, "stage_id": 1, "name": "Round 1", "round_number": 1, "number_of_groups": 1, "status": "pending", "created_at": "2025-07-10T10:00:00.000000Z"},
     *     {"id": 2, "stage_id": 1, "name": "Round 2", "round_number": 2, "number_of_groups": 1, "status": "pending", "created_at": "2025-07-10T10:00:00.000000Z"}
     *   ]
     * }
     * @response 422 scenario="Validation error" {
     *   "success": false, "message": "The stage id field is required."
     * }
     */
    public function index(ListRoundsRequest $request): AnonymousResourceCollection
    {
        $perPage = (int) $request->validated('per_page', 15);
        $rounds  = $this->repository->getByStage((int) $request->validated('stage_id'), $perPage);

        return RoundResource::collection($rounds);
    }

    /**
     * @group Tournament Rounds
     * @authenticated
     *
     * Create round
     *
     * Creates a new round for the given stage. Only the tournament organizer can do this.
     * If `round_number` is not provided, it is auto-assigned as the next available round number.
     *
     * @bodyParam stage_id integer required The stage ID. Example: 1
     * @bodyParam name string required Round name (max 100 chars). Example: Round 1
     * @bodyParam round_number integer optional Round order/number (auto-assigned if omitted). Example: 1
     * @bodyParam number_of_groups integer optional Number of groups (default 1). Example: 2
     *
     * @response 201 scenario="Created" {
     *   "success": true,
     *   "message": "Round created.",
     *   "data": {
     *     "id": 1,
     *     "stage_id": 1,
     *     "name": "Round 1",
     *     "round_number": 1,
     *     "number_of_groups": 1,
     *     "status": "pending",
     *     "created_at": "2025-07-10T10:00:00.000000Z"
     *   }
     * }
     * @response 403 scenario="Not organizer or not your tournament" {
     *   "success": false, "message": "This action is unauthorized."
     * }
     */
    public function store(CreateRoundRequest $request): JsonResponse
    {
        $data  = $request->validated();
        $stage = Stage::findOrFail($data['stage_id']);

        if (! isset($data['round_number'])) {
            $data['round_number'] = $this->repository->nextRoundNumber($stage->id);
        }

        $dto   = CreateRoundDTO::fromArray($data, $stage->id);
        $round = $this->createAction->handle($dto, $stage);

        return response()->json([
            'success' => true,
            'message' => 'Round created.',
            'data'    => new RoundResource($round),
        ], 201);
    }

    /**
     * @group Tournament Rounds
     * @authenticated
     *
     * Show round
     *
     * Returns a single round's data.
     *
     * @bodyParam round_id integer required The round ID. Example: 1
     *
     * @response 200 scenario="Success" {
     *   "success": true,
     *   "data": {"id": 1, "stage_id": 1, "name": "Round 1", "round_number": 1, "number_of_groups": 1, "status": "pending", "created_at": "2025-07-10T10:00:00.000000Z"}
     * }
     * @response 404 scenario="Not found" {
     *   "success": false, "message": "No query results for model [Round]."
     * }
     */
    public function show(ShowRoundRequest $request): JsonResponse
    {
        $round = $this->repository->findById((int) $request->validated('round_id'));

        return response()->json([
            'success' => true,
            'data'    => new RoundResource($round),
        ]);
    }

    /**
     * @group Tournament Rounds
     * @authenticated
     *
     * Update round
     *
     * Updates an existing round. Only the tournament organizer can do this.
     *
     * @bodyParam round_id integer required The round ID. Example: 1
     * @bodyParam name string optional Round name (max 100 chars). Example: Semifinals Match A
     * @bodyParam round_number integer optional Round number. Example: 2
     * @bodyParam number_of_groups integer optional Number of groups. Example: 2
     * @bodyParam status string optional Round status. Enum: pending, active, completed. Example: active
     *
     * @response 200 scenario="Success" {
     *   "success": true,
     *   "message": "Round updated.",
     *   "data": {"id": 1, "stage_id": 1, "name": "Semifinals Match A", "round_number": 2, "number_of_groups": 2, "status": "active", "created_at": "2025-07-10T10:00:00.000000Z"}
     * }
     * @response 403 scenario="Not organizer" {
     *   "success": false, "message": "This action is unauthorized."
     * }
     */
    public function update(UpdateRoundRequest $request): JsonResponse
    {
        $data  = $request->validated();
        $round = $this->repository->findById((int) $data['round_id']);

        unset($data['round_id']);

        try {
            $this->completionGuard->assertCanCompleteRound($round, $data['status'] ?? null);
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

        $updated = $this->repository->update($round, $data);

        return response()->json([
            'success' => true,
            'message' => 'Round updated.',
            'data'    => new RoundResource($updated),
        ]);
    }

    /**
     * @group Tournament Rounds
     * @authenticated
     *
     * Delete round
     *
     * Deletes a round. Only the tournament organizer can do this.
     *
     * @bodyParam round_id integer required The round ID. Example: 1
     *
     * @response 200 scenario="Success" {
     *   "success": true,
     *   "message": "Round deleted."
     * }
     * @response 403 scenario="Not organizer" {
     *   "success": false, "message": "This action is unauthorized."
     * }
     */
    public function destroy(DeleteRoundRequest $request): JsonResponse
    {
        $round = $this->repository->findById((int) $request->validated('round_id'));

        $this->repository->delete($round);

        return response()->json([
            'success' => true,
            'message' => 'Round deleted.',
        ]);
    }
}
