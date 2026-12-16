<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\Player;

use App\Http\Controllers\Controller;
use App\Http\Requests\Player\JoinTournamentRequest;
use App\Http\Requests\Player\LeaveTournamentRequest;
use App\Http\Requests\Player\ListMyParticipatedTournamentsRequest;
use App\Http\Requests\Player\ListPlayerTournamentsRequest;
use App\Http\Requests\Player\ShowPlayerTournamentRequest;
use App\Http\Resources\Tournament\TournamentResource;
use App\Services\Player\PlayerTournamentService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

class PlayerTournamentController extends Controller
{
    public function __construct(
        private readonly PlayerTournamentService $service,
    ) {}

    public function index(ListPlayerTournamentsRequest $request): AnonymousResourceCollection
    {
        $data = $request->validated();
        $tournaments = $this->service->listPublic(
            (int) ($data['per_page'] ?? 15),
            $data['status'] ?? null,
            $data['search'] ?? null,
        );

        return TournamentResource::collection($tournaments)->additional([
            'success' => true,
        ]);
    }

    public function show(ShowPlayerTournamentRequest $request): JsonResponse
    {
        $tournament = $this->service->show((int) $request->validated('tournament_id'));

        return (new TournamentResource($tournament))
            ->additional(['success' => true])
            ->response();
    }

    public function join(JoinTournamentRequest $request): JsonResponse
    {
        $data = $request->validated();
        $tournamentTeam = $this->service->join(
            $request->user()->id,
            (int) $data['tournament_id'],
            (int) $data['team_id'],
        );

        return response()->json([
            'success' => true,
            'message' => 'Team registered successfully. Awaiting approval.',
            'data' => [
                'tournament_id' => $tournamentTeam->tournament_id,
                'team_id' => $tournamentTeam->team_id,
                'status' => $tournamentTeam->status->value,
                'registered_at' => $tournamentTeam->registered_at?->toISOString(),
            ],
        ], 201);
    }

    public function leave(LeaveTournamentRequest $request): JsonResponse
    {
        $data = $request->validated();
        $this->service->leave(
            $request->user()->id,
            (int) $data['tournament_id'],
            (int) $data['team_id'],
        );

        return response()->json([
            'success' => true,
            'message' => 'Team has left the tournament.',
        ]);
    }

    public function participated(ListMyParticipatedTournamentsRequest $request): AnonymousResourceCollection
    {
        $data = $request->validated();
        $tournaments = $this->service->listParticipated(
            $request->user()->id,
            (int) ($data['per_page'] ?? 15),
            $data['status'] ?? null,
        );

        return TournamentResource::collection($tournaments)->additional([
            'success' => true,
        ]);
    }
}
