<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\Tournament;

use App\Actions\Tournament\AddPlayerAction;
use App\Actions\Tournament\CreateTeamAction;
use App\DTOs\CreatePlayerDTO;
use App\DTOs\CreateTeamDTO;
use App\Http\Controllers\Controller;
use App\Http\Requests\Tournament\StorePlayerRequest;
use App\Http\Requests\Tournament\StoreTeamRequest;
use App\Http\Requests\Tournament\UpdatePlayerRequest;
use App\Http\Requests\Tournament\UpdateTeamRequest;
use App\Http\Resources\Tournament\PlayerResource;
use App\Http\Resources\Tournament\TeamResource;
use App\Models\Player;
use App\Models\Team;
use App\Models\Tournament;
use App\Repositories\Contracts\TeamRepositoryInterface;
use App\Services\TeamService;
use Illuminate\Http\JsonResponse;

class TournamentTeamController extends Controller
{
    public function __construct(
        private readonly CreateTeamAction        $createTeam,
        private readonly AddPlayerAction         $addPlayer,
        private readonly TeamRepositoryInterface $repository,
        private readonly TeamService             $service,
    ) {}

    /**
     * @group Tournament Teams
     * @authenticated
     *
     * List teams
     *
     * Returns all teams registered to the given tournament, each with their players.
     *
     * @urlParam tournament integer required The tournament ID. Example: 1
     *
     * @response 200 scenario="Success" {
     *   "success": true,
     *   "data": [{
     *     "id": 1, "name": "Team Alpha", "short_name": "TA", "country": "IND",
     *     "players": [{"id": 1, "name": "Player One", "game_uid": "UID123", "role": "captain"}]
     *   }]
     * }
     */
    public function index(Tournament $tournament): JsonResponse
    {
        $teams = $this->repository->getByTournament($tournament->id);

        return response()->json([
            'success' => true,
            'data'    => TeamResource::collection($teams),
        ]);
    }

    /**
     * @group Tournament Teams
     * @authenticated
     *
     * Create team
     *
     * Creates a new team and registers it to the tournament. Only the tournament organizer can do this.
     *
     * @urlParam tournament integer required The tournament ID. Example: 1
     * @bodyParam name string required Team name (unique within tournament). Example: Team Alpha
     * @bodyParam short_name string optional Short name (max 10 chars). Example: TA
     * @bodyParam country string optional ISO 3166-1 alpha-3 country code. Example: IND
     *
     * @response 201 scenario="Created" {
     *   "success": true,
     *   "message": "Team created and registered to tournament.",
     *   "data": {"id": 1, "name": "Team Alpha", "short_name": "TA", "country": "IND", "players": []}
     * }
     * @response 403 scenario="Not organizer" {
     *   "success": false, "message": "Only the tournament organizer can perform this action."
     * }
     * @response 422 scenario="Tournament full" {
     *   "success": false, "message": "Tournament is full. Maximum 16 teams allowed."
     * }
     */
    public function store(StoreTeamRequest $request, Tournament $tournament): JsonResponse
    {
        $dto  = CreateTeamDTO::fromArray($request->validated(), $request->user()->id);
        $team = $this->createTeam->handle($dto, $tournament);

        return response()->json([
            'success' => true,
            'message' => 'Team created and registered to tournament.',
            'data'    => new TeamResource($team),
        ], 201);
    }

    /**
     * @group Tournament Teams
     * @authenticated
     *
     * Update team
     *
     * Updates a team's details. Only the tournament organizer can do this.
     *
     * @urlParam tournament integer required The tournament ID. Example: 1
     * @urlParam team integer required The team ID. Example: 1
     * @bodyParam name string optional New team name. Example: Team Beta
     * @bodyParam short_name string optional Short name. Example: TB
     * @bodyParam country string optional ISO 3166-1 alpha-3 country code. Example: PAK
     *
     * @response 200 scenario="Success" {
     *   "success": true, "message": "Team updated.",
     *   "data": {"id": 1, "name": "Team Beta"}
     * }
     */
    public function update(UpdateTeamRequest $request, Tournament $tournament, Team $team): JsonResponse
    {
        $updated = $this->service->updateTeam($request->validated(), $team, $tournament);

        return response()->json([
            'success' => true,
            'message' => 'Team updated.',
            'data'    => new TeamResource($updated),
        ]);
    }

    /**
     * @group Tournament Teams
     * @authenticated
     *
     * Show team
     *
     * Returns a single team with all its players.
     *
     * @urlParam tournament integer required The tournament ID. Example: 1
     * @urlParam team integer required The team ID. Example: 1
     *
     * @response 200 scenario="Success" {
     *   "success": true,
     *   "data": {"id": 1, "name": "Team Alpha", "players": []}
     * }
     */
    public function show(Tournament $tournament, Team $team): JsonResponse
    {
        $team = $this->repository->findWithPlayers($team->id);

        return response()->json([
            'success' => true,
            'data'    => new TeamResource($team),
        ]);
    }

    /**
     * @group Tournament Players
     * @authenticated
     *
     * List players
     *
     * Returns all players belonging to a team in a tournament.
     *
     * @urlParam tournament integer required The tournament ID. Example: 1
     * @urlParam team integer required The team ID. Example: 1
     *
     * @response 200 scenario="Success" {
     *   "success": true,
     *   "data": [{"id": 1, "name": "Player One", "game_uid": "UID123", "role": "captain", "country": "IND"}]
     * }
     */
    public function players(Tournament $tournament, Team $team): JsonResponse
    {
        $team = $this->repository->findWithPlayers($team->id);

        return response()->json([
            'success' => true,
            'data'    => PlayerResource::collection($team->players),
        ]);
    }

    /**
     * @group Tournament Players
     * @authenticated
     *
     * Add player
     *
     * Adds a player to a team. Only the tournament organizer can do this.
     *
     * @urlParam tournament integer required The tournament ID. Example: 1
     * @urlParam team integer required The team ID. Example: 1
     * @bodyParam name string required Player display name. Example: Player One
     * @bodyParam game_uid string optional In-game UID. Example: BGMI#123456
     * @bodyParam role string optional Player role. Enum: captain, player, substitute. Example: captain
     * @bodyParam country string optional ISO 3166-1 alpha-3 country code. Example: IND
     * @bodyParam user_id integer optional Link to a registered user account. Example: 5
     *
     * @response 201 scenario="Created" {
     *   "success": true, "message": "Player added to team.",
     *   "data": {"id": 1, "name": "Player One", "game_uid": "BGMI#123456", "role": "captain"}
     * }
     * @response 422 scenario="Team full" {
     *   "success": false, "message": "Team already has the maximum 4 players allowed."
     * }
     */
    public function storePlayer(StorePlayerRequest $request, Tournament $tournament, Team $team): JsonResponse
    {
        $dto    = CreatePlayerDTO::fromArray($request->validated(), $team->id, $request->user()->id);
        $player = $this->addPlayer->handle($dto, $tournament);

        return response()->json([
            'success' => true,
            'message' => 'Player added to team.',
            'data'    => new PlayerResource($player),
        ], 201);
    }

    /**
     * @group Tournament Players
     * @authenticated
     *
     * Update player
     *
     * Updates a player's details. Only the tournament organizer can do this.
     *
     * @urlParam tournament integer required The tournament ID. Example: 1
     * @urlParam team integer required The team ID. Example: 1
     * @urlParam player integer required The player ID. Example: 1
     * @bodyParam name string optional Player display name. Example: Player Two
     * @bodyParam game_uid string optional In-game UID. Example: BGMI#654321
     * @bodyParam role string optional Enum: captain, player, substitute. Example: substitute
     * @bodyParam country string optional ISO 3166-1 alpha-3 country code. Example: PAK
     * @bodyParam status string optional Enum: active, inactive. Example: active
     * @bodyParam user_id integer optional Link to a registered user. Example: 7
     *
     * @response 200 scenario="Success" {
     *   "success": true, "message": "Player updated.",
     *   "data": {"id": 1, "name": "Player Two"}
     * }
     */
    public function updatePlayer(UpdatePlayerRequest $request, Tournament $tournament, Team $team, Player $player): JsonResponse
    {
        $updated = $this->service->updatePlayer($request->validated(), $player, $tournament);

        return response()->json([
            'success' => true,
            'message' => 'Player updated.',
            'data'    => new PlayerResource($updated),
        ]);
    }

    /**
     * @group Tournament Players
     * @authenticated
     *
     * Show player
     *
     * Returns a single player's details.
     *
     * @urlParam tournament integer required The tournament ID. Example: 1
     * @urlParam team integer required The team ID. Example: 1
     * @urlParam player integer required The player ID. Example: 1
     *
     * @response 200 scenario="Success" {
     *   "success": true,
     *   "data": {"id": 1, "name": "Player One", "game_uid": "BGMI#123456", "role": "captain"}
     * }
     */
    public function showPlayer(Tournament $tournament, Team $team, Player $player): JsonResponse
    {
        return response()->json([
            'success' => true,
            'data'    => new PlayerResource($player),
        ]);
    }

    /**
     * @group Tournament Teams
     * @authenticated
     *
     * Delete team
     *
     * Removes a team and all its players from the tournament.
     *
     * @urlParam tournament integer required The tournament ID. Example: 1
     * @urlParam team integer required The team ID. Example: 1
     *
     * @response 200 scenario="Success" {
     *   "success": true, "message": "Team deleted."
     * }
     */
    public function destroyTeam(Tournament $tournament, Team $team): JsonResponse
    {
        $this->service->deleteTeam($team, $tournament);

        return response()->json([
            'success' => true,
            'message' => 'Team deleted.',
        ]);
    }

    /**
     * @group Tournament Players
     * @authenticated
     *
     * Delete player
     *
     * Removes a player from a team.
     *
     * @urlParam tournament integer required The tournament ID. Example: 1
     * @urlParam team integer required The team ID. Example: 1
     * @urlParam player integer required The player ID. Example: 1
     *
     * @response 200 scenario="Success" {
     *   "success": true, "message": "Player deleted."
     * }
     */
    public function destroyPlayer(Tournament $tournament, Team $team, Player $player): JsonResponse
    {
        $this->service->deletePlayer($player, $tournament);

        return response()->json([
            'success' => true,
            'message' => 'Player deleted.',
        ]);
    }
}
