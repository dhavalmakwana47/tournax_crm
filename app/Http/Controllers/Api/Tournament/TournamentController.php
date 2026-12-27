<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\Tournament;

use App\Actions\Tournament\CreateTournamentAction;
use App\Actions\Tournament\ListMyTournamentsAction;
use App\DTOs\CreateTournamentDTO;
use App\DTOs\UpdateTournamentDTO;
use App\Exceptions\IncompleteChildrenException;
use App\Http\Controllers\Controller;
use App\Http\Requests\Tournament\CreateTournamentRequest;
use App\Http\Requests\Tournament\ShowTournamentRequest;
use App\Http\Requests\Tournament\UpdateTournamentRequest;
use App\Http\Resources\Tournament\TournamentResource;
use App\Repositories\Contracts\TournamentRepositoryInterface;
use App\Services\Tournament\TournamentCompletionGuardService;
use App\Services\TournamentRegistrationService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Support\Facades\Log;
use Illuminate\Validation\Rules\Enum;

class TournamentController extends Controller
{
    public function __construct(
        private readonly CreateTournamentAction             $createAction,
        private readonly ListMyTournamentsAction            $listAction,
        private readonly TournamentRepositoryInterface      $repository,
        private readonly TournamentCompletionGuardService   $completionGuard,
    ) {}

    /**
     * @group Tournaments
     * @authenticated
     *
     * My tournaments
     *
     * Returns a paginated list of tournaments created by the authenticated user.
     *
     * @queryParam per_page int Number of results per page (default 15). Example: 15
     *
     * @response 200 scenario="Success" {
     *   "data": [
     *     {
     *       "id": 1,
     *       "name": "BGMI Pro League",
     *       "slug": "bgmi-pro-league-xK9mPq",
     *       "mode": "squad",
     *       "tournament_type": "battle_royale",
     *       "status": "draft",
     *       "max_teams": 16,
     *       "max_players_per_team": 4,
     *       "start_date": "2025-08-01T10:00:00.000000Z",
     *       "end_date": "2025-08-10T20:00:00.000000Z",
     *       "created_at": "2025-07-05T10:00:00.000000Z"
     *     }
     *   ],
     *   "meta": {
     *     "current_page": 1,
     *     "last_page": 1,
     *     "per_page": 15,
     *     "total": 1
     *   }
     * }
     */
    public function index(Request $request): AnonymousResourceCollection
    {
        $perPage     = (int) $request->query('per_page', 10);
        $status      = $request->query('status');

        if ($status !== null) {
            $valid = array_column(\App\Enums\TournamentStatus::cases(), 'value');
            abort_if(! in_array($status, $valid, true), 422, 'Invalid status value. Allowed: ' . implode(', ', $valid));
        }

        $tournaments = $this->listAction->handle($request->user()->id, $perPage, $status, ['stages', 'game', 'settings']);

        return TournamentResource::collection($tournaments);
    }

    /**
     *
     * Creates a new tournament along with its settings. Only authenticated users can create tournaments.
     *
     * @bodyParam name string required Tournament name (max 100 chars). Example: BGMI Pro League
     * @bodyParam description string optional Tournament description. Example: Top 16 squads battle it out.
     * @bodyParam mode string required Game mode. Enum: solo, duo, squad. Example: squad
     * @bodyParam tournament_type string required Tournament format. Enum: league, knockout, swiss, battle_royale. Example: battle_royale
     * @bodyParam max_teams int required Max number of teams (2–10000). Example: 16
     * @bodyParam max_players_per_team int required Players per team (1–20). Example: 4
     * @bodyParam start_date string required Tournament start datetime (must be future). Example: 2025-08-01 10:00:00
     * @bodyParam end_date string required Tournament end datetime (must be after start). Example: 2025-08-10 20:00:00
     * @bodyParam registration_start string optional Registration open datetime. Example: 2025-07-15 00:00:00
     * @bodyParam registration_end string optional Registration close datetime. Example: 2025-07-30 23:59:59
     * @bodyParam check_in_enabled boolean optional Enable check-in. Example: true
     * @bodyParam allow_substitute boolean optional Allow substitute players. Example: false
     * @bodyParam auto_qualify boolean optional Auto-qualify teams. Example: false
     * @bodyParam leaderboard_type string optional Leaderboard scoring type. Enum: points, kills, wins, combined. Example: combined
     * @bodyParam rules string optional Tournament rules (max 5000 chars). Example: No teaming allowed.
     *
     * @response 201 scenario="Created" {
     *   "data": {
     *     "id": 1,
     *     "name": "BGMI Pro League",
     *     "slug": "bgmi-pro-league-xK9mPq",
     *     "mode": "squad",
     *     "tournament_type": "battle_royale",
     *     "status": "draft",
     *     "max_teams": 16,
     *     "max_players_per_team": 4,
     *     "start_date": "2025-08-01T10:00:00.000000Z",
     *     "end_date": "2025-08-10T20:00:00.000000Z",
     *     "settings": {
     *       "registration_start": "2025-07-15T00:00:00.000000Z",
     *       "registration_end": "2025-07-30T23:59:59.000000Z",
     *       "check_in_enabled": true,
     *       "allow_substitute": false,
     *       "auto_qualify": false,
     *       "leaderboard_type": "combined",
     *       "rules": "No teaming allowed."
     *     },
     *     "created_at": "2025-07-05T10:00:00.000000Z"
     *   }
     * }
     * @response 422 scenario="Validation error" {
     *   "message": "The game id field is required.",
     *   "errors": { "game_id": ["The game id field is required."] }
     * }
     */
    public function store(CreateTournamentRequest $request): JsonResponse
    {
        $dto        = CreateTournamentDTO::fromArray($request->validated(), $request->user()->id);
        $tournament = $this->createAction->handle($dto);

        return (new TournamentResource($tournament))
            ->response()
            ->setStatusCode(201);
    }

    /**
     * @group Tournaments
     * @authenticated
     *
     * Show tournament
     *
     * Returns full tournament details for pre-filling the edit form.
     *
     * @bodyParam tournament_id integer required The tournament ID. Example: 1
     *
     * @response 200 scenario="Success" {"data": {"id": 1, "name": "BGMI Pro League", "..." : "..."}}
     * @response 403 scenario="Not owner" {"message": "This action is unauthorized."}
     */
    public function show(ShowTournamentRequest $request): JsonResponse
    {
        $tournament = $this->repository->findById((int) $request->validated('tournament_id'));

        return (new TournamentResource($tournament))->response();
    }

    /**
     * @group Tournaments
     * @authenticated
     *
     * Update tournament
     *
     * Updates an existing tournament. Only the tournament owner can do this.
     * All fields are optional — send only what needs to change.
     *
     * @bodyParam tournament_id integer required The tournament ID. Example: 1
     * @bodyParam name string optional Tournament name. Example: BGMI Pro League S2
     * @bodyParam description string optional Description. Example: Updated description.
     * @bodyParam mode string optional Game mode. Enum: solo, duo, squad. Example: duo
     * @bodyParam tournament_type string optional Format. Enum: league, knockout, swiss, battle_royale. Example: knockout
     * @bodyParam max_teams integer optional Max teams (2–10000). Example: 32
     * @bodyParam max_players_per_team integer optional Players per team (1–20). Example: 2
     * @bodyParam start_date string optional Start datetime. Example: 2025-09-01 10:00:00
     * @bodyParam end_date string optional End datetime (after start). Example: 2025-09-10 20:00:00
     * @bodyParam registration_start string optional Registration open. Example: 2025-08-15 00:00:00
     * @bodyParam registration_end string optional Registration close. Example: 2025-08-30 23:59:59
     * @bodyParam check_in_enabled boolean optional. Example: true
     * @bodyParam allow_substitute boolean optional. Example: false
     * @bodyParam auto_qualify boolean optional. Example: false
     * @bodyParam leaderboard_type string optional Enum: points, kills, wins, combined. Example: kills
     * @bodyParam rules string optional Max 5000 chars. Example: No teaming.
     *
     * @response 200 scenario="Success" {"data": {"id": 1, "name": "BGMI Pro League S2", "..." : "..."}}
     * @response 403 scenario="Not owner" {"message": "This action is unauthorized."}
     */
    public function update(UpdateTournamentRequest $request): JsonResponse
    {
        $data       = $request->validated();
        $tournament = $this->repository->findById((int) $data['tournament_id']);

        unset($data['tournament_id']);

        $dto = UpdateTournamentDTO::fromArray($data);

        try {
            $this->completionGuard->assertCanCompleteTournament($tournament, $dto->status);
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

        $updated = $this->repository->update($tournament, $dto);

        return (new TournamentResource($updated))->response();
    }

    public function updateStatus(Request $request): JsonResponse
    {
        $data = $request->validate([
            'tournament_id' => ['required', 'integer', 'exists:tournaments,id'],
            'status'        => ['required', new Enum(\App\Enums\TournamentStatus::class)],
        ]);

        $tournament = $this->repository->findById((int) $data['tournament_id']);
        abort_if((int) $tournament->created_by !== (int) $request->user()->id, 403, 'Unauthorized access to this tournament.');

        try {
            $this->completionGuard->assertCanCompleteTournament($tournament, (string) $data['status']);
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

        $dto = UpdateTournamentDTO::fromArray(['status' => $data['status']]);
        $updated = $this->repository->update($tournament, $dto);

        return response()->json([
            'success' => true,
            'message' => 'Tournament status updated to ' . ucfirst((string) $data['status']) . '.',
            'data'    => (new TournamentResource($updated))->resolve(),
        ]);
    }

    public function toggleRegistration(Request $request, TournamentRegistrationService $registrationService): JsonResponse
    {
        $data = $request->validate([
            'tournament_id' => ['required', 'integer', 'exists:tournaments,id'],
            'enabled'       => ['required', 'boolean'],
        ]);

        $tournament = $this->repository->findById((int) $data['tournament_id']);
        abort_if((int) $tournament->created_by !== (int) $request->user()->id, 403, 'Unauthorized access to this tournament.');

        $enabled = (bool) $data['enabled'];
        $registrationService->toggleRegistration($tournament, $enabled);

        $fresh = $this->repository->findById((int) $tournament->id);

        return response()->json([
            'success' => true,
            'message' => $enabled
                ? 'Open registration link is now active for teams!'
                : 'Open registration link has been disabled.',
            'data'    => (new TournamentResource($fresh))->resolve(),
        ]);
    }
}
