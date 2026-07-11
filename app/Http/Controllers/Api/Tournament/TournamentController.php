<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\Tournament;

use App\Actions\Tournament\CreateTournamentAction;
use App\Actions\Tournament\ListMyTournamentsAction;
use App\DTOs\CreateTournamentDTO;
use App\Http\Controllers\Controller;
use App\Http\Requests\Tournament\CreateTournamentRequest;
use App\Http\Resources\Tournament\TournamentResource;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

class TournamentController extends Controller
{
    public function __construct(
        private readonly CreateTournamentAction    $createAction,
        private readonly ListMyTournamentsAction   $listAction,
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
        $perPage     = (int) $request->query('per_page', 15);
        $tournaments = $this->listAction->handle($request->user()->id, $perPage);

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
     * @bodyParam max_teams int required Max number of teams (2–512). Example: 16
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
}
