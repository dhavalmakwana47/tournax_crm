<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\DTOs\GameDTO;
use App\Exceptions\GameException;
use App\Http\Requests\Game\StoreGameRequest;
use App\Http\Requests\Game\UpdateGameRequest;
use App\Http\Resources\GameResource;
use App\Models\Game;
use App\Services\GameService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\View\View;

class GameController extends Controller
{
    public function __construct(private readonly GameService $gameService) {}

    public function index(): AnonymousResourceCollection
    {
        return GameResource::collection($this->gameService->list());
    }

    public function webIndex(): View
    {
        return view('games.index');
    }

    public function datatable(): JsonResponse
    {
        $query = Game::withCount(['tournaments', 'teams', 'players']);

        return datatables()->eloquent($query)
            ->addColumn('actions', fn(Game $g) => $g->id)
            ->toJson();
    }

    public function show(string $game): GameResource
    {
        return new GameResource($this->gameService->find($game));
    }

    public function store(StoreGameRequest $request): GameResource
    {
        $game = $this->gameService->create(GameDTO::fromRequest($request->validated()));

        return (new GameResource($game))->response()->setStatusCode(201)->getData(true)
            ? new GameResource($game)
            : new GameResource($game);
    }

    public function update(UpdateGameRequest $request, string $game): GameResource
    {
        return new GameResource($this->gameService->update($game, GameDTO::fromRequest($request->validated())));
    }

    public function destroy(string $game): JsonResponse
    {
        try {
            $this->gameService->delete($game);
        } catch (GameException $e) {
            return response()->json(['message' => $e->getMessage()], 422);
        }

        return response()->json(['message' => 'Game deleted successfully.']);
    }
}
