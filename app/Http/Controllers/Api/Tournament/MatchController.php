<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\Tournament;

use App\Actions\Tournament\CreateMatchAction;
use App\Actions\Tournament\SyncMatchLinkedGroupsAction;
use App\DTOs\CreateMatchDTO;
use App\Http\Controllers\Controller;
use App\Http\Requests\Tournament\CreateMatchRequest;
use App\Http\Requests\Tournament\DeleteMatchRequest;
use App\Http\Requests\Tournament\ListMatchesRequest;
use App\Http\Requests\Tournament\ShowMatchRequest;
use App\Http\Requests\Tournament\UpdateMatchRequest;
use App\Http\Requests\Tournament\UpdateMatchRoomRequest;
use App\Http\Requests\Tournament\AddMatchTeamRequest;
use App\Http\Requests\Tournament\RemoveMatchTeamRequest;
use App\Http\Requests\Tournament\UpdateMatchSlotsRequest;
use App\Http\Resources\Tournament\MatchResource;
use App\Models\Group;
use App\Repositories\Contracts\MatchRepositoryInterface;
use App\Services\MatchService;
use App\Services\Player\PlayerNotificationService;
use Illuminate\Http\JsonResponse;

class MatchController extends Controller
{
    public function __construct(
        private readonly CreateMatchAction             $createAction,
        private readonly SyncMatchLinkedGroupsAction   $syncLinkedGroupsAction,
        private readonly MatchRepositoryInterface      $repository,
        private readonly MatchService                  $service,
    ) {}

    /**
     * @group Tournament Matches
     * @authenticated
     *
     * List matches
     *
     * Returns all matches for the given group ordered by their match number.
     *
     * @bodyParam group_id integer required The group ID. Example: 1
     *
     * @response 200 scenario="Success" {
     *   "success": true,
     *   "data": [
     *     {"id": 1, "group_id": 1, "match_number": 1, "name": "Match 1", "map": "Erangel", "scheduled_at": "2025-07-10T11:00:00.000000Z", "started_at": null, "ended_at": null, "status": "scheduled", "created_at": "2025-07-10T10:00:00.000000Z"}
     *   ]
     * }
     */
    public function index(ListMatchesRequest $request): JsonResponse
    {
        $matches = $this->repository->getByGroup(
            (int) $request->validated('group_id'),
            $request->validated('status')
        );

        return response()->json([
            'success' => true,
            'data'    => MatchResource::collection($matches),
        ]);
    }

    /**
     * @group Tournament Matches
     * @authenticated
     *
     * Create match
     *
     * Creates a new match for the given group. Only the tournament organizer can do this.
     *
     * @bodyParam group_id integer required The group ID. Example: 1
     * @bodyParam match_number integer required Match number. Example: 1
     * @bodyParam name string optional Match name. Example: Match 1
     * @bodyParam map string optional Map name. Example: Miramar
     * @bodyParam scheduled_at string optional Scheduled time. Example: 2025-07-10 11:00:00
     * @bodyParam status string optional Match status. Enum: scheduled, live, completed, cancelled. Example: scheduled
     *
     * @response 201 scenario="Created" {
     *   "success": true,
     *   "message": "Match created.",
     *   "data": {
     *     "id": 1,
     *     "group_id": 1,
     *     "match_number": 1,
     *     "name": "Match 1",
     *     "map": "Miramar",
     *     "scheduled_at": "2025-07-10T11:00:00.000000Z",
     *     "started_at": null,
     *     "ended_at": null,
     *     "status": "scheduled",
     *     "created_at": "2025-07-10T10:00:00.000000Z"
     *   }
     * }
     */
    public function store(CreateMatchRequest $request): JsonResponse
    {
        $data  = $request->validated();
        $group = Group::findOrFail($data['group_id']);

        $dto   = CreateMatchDTO::fromArray($data, $group->id);
        $match = $this->createAction->handle($dto, $group);

        return response()->json([
            'success' => true,
            'message' => 'Match created.',
            'data'    => new MatchResource($match),
        ], 201);
    }

    /**
     * @group Tournament Matches
     * @authenticated
     *
     * Show match
     *
     * Returns a single match's data.
     *
     * @bodyParam match_id integer required The match ID. Example: 1
     *
     * @response 200 scenario="Success" {
     *   "success": true,
     *   "data": {"id": 1, "group_id": 1, "match_number": 1, "name": "Match 1", "map": "Miramar", "scheduled_at": "2025-07-10T11:00:00.000000Z", "started_at": null, "ended_at": null, "status": "scheduled", "created_at": "2025-07-10T10:00:00.000000Z"}
     * }
     */
    public function show(ShowMatchRequest $request): JsonResponse
    {
        $match = $this->repository->findById((int) $request->validated('match_id'));

        return response()->json([
            'success' => true,
            'data'    => new MatchResource($match),
        ]);
    }

    /**
     * @group Tournament Matches
     * @authenticated
     *
     * Update match
     *
     * Updates an existing match. Only the tournament organizer can do this.
     *
     * @bodyParam match_id integer required The match ID. Example: 1
     * @bodyParam match_number integer optional Match number. Example: 2
     * @bodyParam name string optional Match name. Example: Match A
     * @bodyParam map string optional Map name. Example: Erangel
     * @bodyParam scheduled_at string optional Scheduled time. Example: 2025-07-10 12:00:00
     * @bodyParam started_at string optional Match start time. Example: 2025-07-10 12:05:00
     * @bodyParam ended_at string optional Match end time. Example: 2025-07-10 12:35:00
     * @bodyParam status string optional Match status. Enum: scheduled, live, completed, cancelled. Example: live
     *
     * @response 200 scenario="Success" {
     *   "success": true,
     *   "message": "Match updated.",
     *   "data": {"id": 1, "group_id": 1, "match_number": 2, "name": "Match A", "map": "Erangel", "scheduled_at": "2025-07-10T12:00:00.000000Z", "started_at": "2025-07-10T12:05:00.000000Z", "ended_at": null, "status": "live", "created_at": "2025-07-10T10:00:00.000000Z"}
     * }
     */
    public function update(UpdateMatchRequest $request): JsonResponse
    {
        $data  = $request->validated();
        $match = $this->repository->findById((int) $data['match_id']);
        $match->loadMissing(['groups', 'group']);

        unset($data['match_id']);
        $groupIds = array_key_exists('group_ids', $data)
            ? array_map('intval', (array) $data['group_ids'])
            : null;
        unset($data['group_ids']);

        $updated = $this->repository->update($match, $data);

        if ($groupIds !== null && $updated->isTournamentMatch()) {
            if ($updated->match_type?->value === 'simple') {
                $groupIds = $updated->group_id !== null ? [(int) $updated->group_id] : $groupIds;
            }
            $this->syncLinkedGroupsAction->handle($updated, $groupIds);
            $updated = $updated->fresh(['teams', 'groups', 'results']);
        }

        return response()->json([
            'success' => true,
            'message' => 'Match updated.',
            'data'    => new MatchResource($updated),
        ]);
    }

    /**
     * @group Tournament Matches
     * @authenticated
     *
     * Delete match
     *
     * Deletes a match. Only the tournament organizer can do this.
     *
     * @bodyParam match_id integer required The match ID. Example: 1
     *
     * @response 200 scenario="Success" {
     *   "success": true,
     *   "message": "Match deleted."
     * }
     */
    public function destroy(DeleteMatchRequest $request): JsonResponse
    {
        $match = $this->repository->findById((int) $request->validated('match_id'));

        $this->repository->delete($match);

        return response()->json([
            'success' => true,
            'message' => 'Match deleted.',
        ]);
    }

    /**
     * @group Tournament Matches
     * @authenticated
     *
     * Add Team to Match
     *
     * Assigns a group-assigned team to a match. Only the tournament organizer can do this.
     *
     * @bodyParam match_id integer required The match ID. Example: 1
     * @bodyParam team_id integer required The team ID. Example: 5
     * @bodyParam slot integer optional Slot number (e.g. drop slot or seed inside match). Example: 1
     * @bodyParam lane string optional Lane assignment (if applicable). Example: Top Lane
     *
     * @response 200 scenario="Success" {
     *   "success": true,
     *   "message": "Team added to match.",
     *   "data": {
     *     "id": 1,
     *     "group_id": 1,
     *     "match_number": 1,
     *     "name": "Match 1",
     *     "map": "Miramar",
     *     "scheduled_at": "2025-07-10T11:00:00.000000Z",
     *     "status": "scheduled",
     *     "teams": [
     *       {"id": 5, "name": "Alpha Esports", "short_name": "AES", "logo": null, "country": "US", "slot": 1, "lane": "Top Lane", "status": "confirmed"}
     *     ]
     *   }
     * }
     */
    public function addTeam(AddMatchTeamRequest $request): JsonResponse
    {
        $matchId = (int) $request->validated('match_id');
        $teamId  = (int) $request->validated('team_id');
        $slot    = $request->has('slot') ? (int) $request->validated('slot') : null;
        $lane    = $request->has('lane') ? $request->validated('lane') : null;

        $match = $this->repository->findById($matchId);

        $this->service->addTeam($match, $teamId, $slot, $lane);

        return response()->json([
            'success' => true,
            'message' => 'Team added to match.',
            'data'    => new MatchResource($match->fresh()->load('teams')),
        ]);
    }

    /**
     * @group Tournament Matches
     * @authenticated
     *
     * Remove Team from Match
     *
     * Removes a team assignment from a match. Only the tournament organizer can do this.
     *
     * @bodyParam match_id integer required The match ID. Example: 1
     * @bodyParam team_id integer required The team ID. Example: 5
     *
     * @response 200 scenario="Success" {
     *   "success": true,
     *   "message": "Team removed from match.",
     *   "data": {
     *     "id": 1,
     *     "group_id": 1,
     *     "match_number": 1,
     *     "name": "Match 1",
     *     "map": "Miramar",
     *     "status": "scheduled",
     *     "teams": []
     *   }
     * }
     */
    public function removeTeam(RemoveMatchTeamRequest $request): JsonResponse
    {
        $matchId = (int) $request->validated('match_id');
        $teamId  = (int) $request->validated('team_id');

        $match = $this->repository->findById($matchId);

        $this->service->removeTeam($match, $teamId);

        return response()->json([
            'success' => true,
            'message' => 'Team removed from match.',
            'data'    => new MatchResource($match->fresh()->load('teams')),
        ]);
    }

    /**
     * @group Tournament Matches
     * @authenticated
     *
     * Bulk Update Match Team Slots
     *
     * Updates or swaps team slots in a match in a single request.
     *
     * @bodyParam match_id integer required The match ID. Example: 1
     * @bodyParam slots array required Array of objects with team_id and slot. Example: [{"team_id": 5, "slot": 1}, {"team_id": 6, "slot": 2}]
     */
    public function updateSlots(UpdateMatchSlotsRequest $request): JsonResponse
    {
        $matchId = (int) $request->validated('match_id');
        $slots   = (array) $request->validated('slots');

        $match = $this->repository->findById($matchId);

        $this->service->updateSlots($match, $slots);

        return response()->json([
            'success' => true,
            'message' => 'Match team slots updated successfully.',
            'data'    => new MatchResource($match->fresh()->load('teams')),
        ]);
    }

    public function updateRoom(UpdateMatchRoomRequest $request, PlayerNotificationService $notificationService): JsonResponse
    {
        $data = $request->validated();
        $match = $this->repository->findById((int) $data['match_id']);
        $match->loadMissing('group.round.stage.tournament');

        $wasRoomPublished = $match->hasPublishedRoom();
        $roomId = array_key_exists('room_id', $data) ? $data['room_id'] : $match->room_id;
        $roomPassword = array_key_exists('room_password', $data) ? $data['room_password'] : $match->room_password;
        $publishRoom = (bool) $data['publish_room'];

        if ($publishRoom && empty($roomId)) {
            return response()->json([
                'success' => false,
                'message' => 'Enter a Room ID before publishing lobby credentials to players.',
            ], 422);
        }

        $updated = $this->repository->update($match, [
            'room_id'           => $roomId,
            'room_password'     => $roomPassword,
            'room_published_at' => $publishRoom ? ($match->room_published_at ?? now()) : null,
        ]);

        if (! $wasRoomPublished && $updated->hasPublishedRoom() && $updated->isTournamentMatch()) {
            $notificationService->notifyRoomPublished($updated);
        }

        return response()->json([
            'success' => true,
            'message' => $publishRoom
                ? 'Room ID & password published to eligible squads.'
                : 'Room credentials updated and hidden from players.',
            'data'    => new MatchResource($updated->fresh()->load(['teams', 'groups'])),
        ]);
    }
}
