<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\Tournament;

use App\Actions\Tournament\CreateGroupAction;
use App\DTOs\CreateGroupDTO;
use App\Exceptions\IncompleteChildrenException;
use App\Http\Controllers\Controller;
use App\Http\Requests\Tournament\CreateGroupRequest;
use App\Http\Requests\Tournament\DeleteGroupRequest;
use App\Http\Requests\Tournament\ListGroupsRequest;
use App\Http\Requests\Tournament\ShowGroupRequest;
use App\Http\Requests\Tournament\UpdateGroupRequest;
use App\Http\Requests\Tournament\AddGroupTeamRequest;
use App\Http\Requests\Tournament\RemoveGroupTeamRequest;
use App\Http\Resources\Tournament\GroupResource;
use App\Models\Round;
use App\Repositories\Contracts\GroupRepositoryInterface;
use App\Services\GroupService;
use App\Services\Tournament\TournamentCompletionGuardService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

class GroupController extends Controller
{
    public function __construct(
        private readonly CreateGroupAction                  $createAction,
        private readonly GroupRepositoryInterface           $repository,
        private readonly GroupService                       $service,
        private readonly TournamentCompletionGuardService   $completionGuard,
    ) {}

    /**
     * @group Tournament Groups
     * @authenticated
     *
     * List groups
     *
     * Returns all groups for the given round ordered by their display order.
     *
     * @bodyParam round_id integer required The round ID. Example: 1
     *
     * @response 200 scenario="Success" {
     *   "success": true,
     *   "data": [
     *     {"id": 1, "round_id": 1, "name": "Group A", "display_order": 1, "status": "pending", "created_at": "2025-07-10T10:00:00.000000Z"},
     *     {"id": 2, "round_id": 1, "name": "Group B", "display_order": 2, "status": "pending", "created_at": "2025-07-10T10:00:00.000000Z"}
     *   ]
     * }
     */
    public function index(ListGroupsRequest $request): AnonymousResourceCollection
    {
        $perPage = (int) $request->validated('per_page', 15);
        $groups  = $this->repository->getByRound((int) $request->validated('round_id'), $perPage);

        return GroupResource::collection($groups);
    }

    /**
     * @group Tournament Groups
     * @authenticated
     *
     * Create group
     *
     * Creates a new group for the given round. Only the tournament organizer can do this.
     *
     * @bodyParam round_id integer required The round ID. Example: 1
     * @bodyParam name string required Group name (max 10 chars). Example: Group A
     * @bodyParam display_order integer optional Group display order. Example: 1
     * @bodyParam status string optional Group status. Enum: pending, active, completed. Example: pending
     *
     * @response 201 scenario="Created" {
     *   "success": true,
     *   "message": "Group created.",
     *   "data": {
     *     "id": 1,
     *     "round_id": 1,
     *     "name": "Group A",
     *     "display_order": 1,
     *     "status": "pending",
     *     "created_at": "2025-07-10T10:00:00.000000Z"
     *   }
     * }
     */
    public function store(CreateGroupRequest $request): JsonResponse
    {
        $data  = $request->validated();
        $round = Round::findOrFail($data['round_id']);

        if (! isset($data['display_order'])) {
            $data['display_order'] = $this->repository->nextDisplayOrder($round->id);
        }

        $dto   = CreateGroupDTO::fromArray($data, $round->id);
        $group = $this->createAction->handle($dto, $round);

        return response()->json([
            'success' => true,
            'message' => 'Group created.',
            'data'    => new GroupResource($group),
        ], 201);
    }

    /**
     * @group Tournament Groups
     * @authenticated
     *
     * Show group
     *
     * Returns a single group's data.
     *
     * @bodyParam group_id integer required The group ID. Example: 1
     *
     * @response 200 scenario="Success" {
     *   "success": true,
     *   "data": {"id": 1, "round_id": 1, "name": "Group A", "display_order": 1, "status": "pending", "created_at": "2025-07-10T10:00:00.000000Z"}
     * }
     */
    public function show(ShowGroupRequest $request): JsonResponse
    {
        $group = $this->repository->findById((int) $request->validated('group_id'));

        return response()->json([
            'success' => true,
            'data'    => new GroupResource($group),
        ]);
    }

    /**
     * @group Tournament Groups
     * @authenticated
     *
     * Update group
     *
     * Updates an existing group. Only the tournament organizer can do this.
     *
     * @bodyParam group_id integer required The group ID. Example: 1
     * @bodyParam name string optional Group name (max 10 chars). Example: Group Alpha
     * @bodyParam display_order integer optional Group display order. Example: 2
     * @bodyParam status string optional Group status. Enum: pending, active, completed. Example: active
     *
     * @response 200 scenario="Success" {
     *   "success": true,
     *   "message": "Group updated.",
     *   "data": {"id": 1, "round_id": 1, "name": "Group Alpha", "display_order": 2, "status": "active", "created_at": "2025-07-10T10:00:00.000000Z"}
     * }
     */
    public function update(UpdateGroupRequest $request): JsonResponse
    {
        $data  = $request->validated();
        $group = $this->repository->findById((int) $data['group_id']);

        unset($data['group_id']);

        try {
            $this->completionGuard->assertCanCompleteGroup($group, $data['status'] ?? null);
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

        $updated = $this->repository->update($group, $data);

        return response()->json([
            'success' => true,
            'message' => 'Group updated.',
            'data'    => new GroupResource($updated),
        ]);
    }

    /**
     * @group Tournament Groups
     * @authenticated
     *
     * Delete group
     *
     * Deletes a group. Only the tournament organizer can do this.
     *
     * @bodyParam group_id integer required The group ID. Example: 1
     *
     * @response 200 scenario="Success" {
     *   "success": true,
     *   "message": "Group deleted."
     * }
     */
    public function destroy(DeleteGroupRequest $request): JsonResponse
    {
        $group = $this->repository->findById((int) $request->validated('group_id'));

        $this->repository->delete($group);

        return response()->json([
            'success' => true,
            'message' => 'Group deleted.',
        ]);
    }

    /**
     * @group Tournament Groups
     * @authenticated
     *
     * Add Team to Group
     *
     * Assigns a registered tournament team to a group. Only the tournament organizer can do this.
     *
     * @bodyParam group_id integer required The group ID. Example: 1
     * @bodyParam team_id integer required The team ID. Example: 5
     * @bodyParam seed integer optional Seeding index for the team in the group. Example: 1
     *
     * @response 200 scenario="Success" {
     *   "success": true,
     *   "message": "Team added to group.",
     *   "data": {
     *     "id": 1,
     *     "round_id": 1,
     *     "name": "Group A",
     *     "display_order": 1,
     *     "status": "pending",
     *     "created_at": "2025-07-10T10:00:00.000000Z",
     *     "teams": [
     *       {"id": 5, "name": "Alpha Esports", "short_name": "AES", "logo": null, "country": "US", "seed": 1, "joined_at": "2025-07-10T10:05:00.000000Z"}
     *     ]
     *   }
     * }
     */
    public function addTeam(AddGroupTeamRequest $request): JsonResponse
    {
        $groupId = (int) $request->validated('group_id');
        $teamId  = (int) $request->validated('team_id');
        $seed    = $request->has('seed') ? (int) $request->validated('seed') : null;

        $group = $this->repository->findById($groupId);

        $this->service->addTeam($group, $teamId, $seed);

        return response()->json([
            'success' => true,
            'message' => 'Team added to group.',
            'data'    => new GroupResource($group->fresh()->load('teams')),
        ]);
    }

    /**
     * @group Tournament Groups
     * @authenticated
     *
     * Remove Team from Group
     *
     * Removes a team assignment from a group. Only the tournament organizer can do this.
     *
     * @bodyParam group_id integer required The group ID. Example: 1
     * @bodyParam team_id integer required The team ID. Example: 5
     *
     * @response 200 scenario="Success" {
     *   "success": true,
     *   "message": "Team removed from group.",
     *   "data": {
     *     "id": 1,
     *     "round_id": 1,
     *     "name": "Group A",
     *     "display_order": 1,
     *     "status": "pending",
     *     "created_at": "2025-07-10T10:00:00.000000Z",
     *     "teams": []
     *   }
     * }
     */
    public function removeTeam(RemoveGroupTeamRequest $request): JsonResponse
    {
        $groupId = (int) $request->validated('group_id');
        $teamId  = (int) $request->validated('team_id');

        $group = $this->repository->findById($groupId);

        $this->service->removeTeam($group, $teamId);

        return response()->json([
            'success' => true,
            'message' => 'Team removed from group.',
            'data'    => new GroupResource($group->fresh()->load('teams')),
        ]);
    }
}
