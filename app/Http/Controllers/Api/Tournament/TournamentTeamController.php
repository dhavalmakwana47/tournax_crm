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

    public function index(Tournament $tournament): JsonResponse
    {
        $teams = $this->repository->getByTournament($tournament->id);

        return response()->json([
            'success' => true,
            'data'    => TeamResource::collection($teams),
        ]);
    }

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

    public function update(UpdateTeamRequest $request, Tournament $tournament, Team $team): JsonResponse
    {
        $updated = $this->service->updateTeam($request->validated(), $team, $tournament);

        return response()->json([
            'success' => true,
            'message' => 'Team updated.',
            'data'    => new TeamResource($updated),
        ]);
    }

    public function show(Tournament $tournament, Team $team): JsonResponse
    {
        $team = $this->repository->findWithPlayers($team->id);

        return response()->json([
            'success' => true,
            'data'    => new TeamResource($team),
        ]);
    }

    public function players(Tournament $tournament, Team $team): JsonResponse
    {
        $team = $this->repository->findWithPlayers($team->id);

        return response()->json([
            'success' => true,
            'data'    => PlayerResource::collection($team->players),
        ]);
    }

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

    public function updatePlayer(UpdatePlayerRequest $request, Tournament $tournament, Team $team, Player $player): JsonResponse
    {
        $updated = $this->service->updatePlayer($request->validated(), $player, $tournament);

        return response()->json([
            'success' => true,
            'message' => 'Player updated.',
            'data'    => new PlayerResource($updated),
        ]);
    }

    public function showPlayer(Tournament $tournament, Team $team, Player $player): JsonResponse
    {
        return response()->json([
            'success' => true,
            'data'    => new PlayerResource($player),
        ]);
    }

    public function destroyTeam(Tournament $tournament, Team $team): JsonResponse
    {
        $this->service->deleteTeam($team, $tournament);

        return response()->json([
            'success' => true,
            'message' => 'Team deleted.',
        ]);
    }

    public function destroyPlayer(Tournament $tournament, Team $team, Player $player): JsonResponse
    {
        $this->service->deletePlayer($player, $tournament);

        return response()->json([
            'success' => true,
            'message' => 'Player deleted.',
        ]);
    }
}
