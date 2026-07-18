<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\Tournament;

use App\Actions\Tournament\CreatePointSystemAction;
use App\DTOs\CreatePointSystemDTO;
use App\Http\Controllers\Controller;
use App\Http\Requests\Tournament\CreatePointSystemRequest;
use App\Http\Requests\Tournament\DeletePointSystemRequest;
use App\Http\Requests\Tournament\ListPointSystemsRequest;
use App\Http\Requests\Tournament\ShowPointSystemRequest;
use App\Http\Requests\Tournament\UpdatePointSystemRequest;
use App\Http\Resources\Tournament\PointSystemResource;
use App\Repositories\Contracts\PointSystemRepositoryInterface;
use App\Services\PointSystemService;
use Illuminate\Http\JsonResponse;

class PointSystemController extends Controller
{
    public function __construct(
        private readonly CreatePointSystemAction             $createAction,
        private readonly PointSystemRepositoryInterface      $repository,
        private readonly PointSystemService                  $service,
    ) {}

    /**
     * @group Point Systems
     * @authenticated
     *
     * List point systems
     *
     * Returns point systems available for a group or default/global point systems.
     *
     * @bodyParam group_id integer optional Group ID. Example: 1
     *
     * @response 200 scenario="Success" {
     *   "success": true,
     *   "data": [
     *     {"id": 1, "group_id": 1, "name": "BGMI 10 Point", "code": "bgmi_10", "kill_point": 1.00, "is_default": false, "status": true, "created_at": "2025-07-10T10:00:00.000000Z"}
     *   ]
     * }
     */
    public function index(ListPointSystemsRequest $request): JsonResponse
    {
        $groupId = $request->has('group_id') ? (int) $request->validated('group_id') : null;
        $pointSystems = $this->repository->getByGroupOrDefaults($groupId);

        return response()->json([
            'success' => true,
            'data'    => PointSystemResource::collection($pointSystems),
        ]);
    }

    /**
     * @group Point Systems
     * @authenticated
     *
     * Create point system
     *
     * Creates a new point system with placement rules.
     *
     * @bodyParam group_id integer optional Group ID (only if group specific). Example: 1
     * @bodyParam name string required Point system name. Example: BGMI 10 Point
     * @bodyParam code string required Point system unique code. Example: bgmi_10
     * @bodyParam kill_point number required Kill points. Example: 1.00
     * @bodyParam description string optional Description. Example: BGMI 10 point rule
     * @bodyParam is_default boolean optional Default flag (Super Admin only). Example: false
     * @bodyParam status boolean optional Status flag. Example: true
     * @bodyParam rules array required Rules list.
     * @bodyParam rules.*.placement integer required Placement index. Example: 1
     * @bodyParam rules.*.placement_points number required Points for placement. Example: 10
     *
     * @response 201 scenario="Created" {
     *   "success": true,
     *   "message": "Point system created.",
     *   "data": {
     *     "id": 1,
     *     "group_id": 1,
     *     "name": "BGMI 10 Point",
     *     "code": "bgmi_10",
     *     "kill_point": 1.00,
     *     "is_default": false,
     *     "status": true,
     *     "rules": [
     *       {"id": 1, "placement": 1, "placement_points": 10.00}
     *     ]
     *   }
     * }
     */
    public function store(CreatePointSystemRequest $request): JsonResponse
    {
        $data = $request->validated();
        $groupId = isset($data['group_id']) ? (int) $data['group_id'] : null;

        $dto = CreatePointSystemDTO::fromArray($data, $groupId);
        $pointSystem = $this->createAction->handle($dto);

        return response()->json([
            'success' => true,
            'message' => 'Point system created.',
            'data'    => new PointSystemResource($pointSystem),
        ], 201);
    }

    /**
     * @group Point Systems
     * @authenticated
     *
     * Show point system
     *
     * Returns a single point system's details and placement rules.
     *
     * @bodyParam point_system_id integer required Point system ID. Example: 1
     *
     * @response 200 scenario="Success" {
     *   "success": true,
     *   "data": {"id": 1, "group_id": 1, "name": "BGMI 10 Point", "code": "bgmi_10", "kill_point": 1.00, "rules": [{"id": 1, "placement": 1, "placement_points": 10.00}]}
     * }
     */
    public function show(ShowPointSystemRequest $request): JsonResponse
    {
        $pointSystem = $this->repository->findById((int) $request->validated('point_system_id'));

        return response()->json([
            'success' => true,
            'data'    => new PointSystemResource($pointSystem),
        ]);
    }

    /**
     * @group Point Systems
     * @authenticated
     *
     * Update point system
     *
     * Updates an existing point system and recreates its placement rules if provided.
     *
     * @bodyParam point_system_id integer required Point system ID. Example: 1
     * @bodyParam name string optional Name. Example: BGMI 10 Point Update
     * @bodyParam code string optional Code. Example: bgmi_10_upd
     * @bodyParam rules array optional Replaced rules list.
     *
     * @response 200 scenario="Success" {
     *   "success": true,
     *   "message": "Point system updated.",
     *   "data": {"id": 1, "name": "BGMI 10 Point Update", "code": "bgmi_10_upd"}
     * }
     */
    public function update(UpdatePointSystemRequest $request): JsonResponse
    {
        $data = $request->validated();
        $pointSystem = $this->repository->findById((int) $data['point_system_id']);

        unset($data['point_system_id']);

        $updated = $this->service->update($pointSystem, $data);

        return response()->json([
            'success' => true,
            'message' => 'Point system updated.',
            'data'    => new PointSystemResource($updated),
        ]);
    }

    /**
     * @group Point Systems
     * @authenticated
     *
     * Delete point system
     *
     * Deletes a point system.
     *
     * @bodyParam point_system_id integer required Point system ID. Example: 1
     *
     * @response 200 scenario="Success" {
     *   "success": true,
     *   "message": "Point system deleted."
     * }
     */
    public function destroy(DeletePointSystemRequest $request): JsonResponse
    {
        $pointSystem = $this->repository->findById((int) $request->validated('point_system_id'));
        $this->service->delete($pointSystem);

        return response()->json([
            'success' => true,
            'message' => 'Point system deleted.',
        ]);
    }
}
