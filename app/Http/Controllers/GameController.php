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

    /**
     * @group Games
     * @unauthenticated
     *
     * List all games
     */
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
        $query = Game::withCount(['tournaments']);

        return datatables()->eloquent($query)
            ->addColumn('actions', fn(Game $g) => $g->id)
            ->toJson();
    }

    /**
     * @group Games
     * @unauthenticated
     *
     * Get a single game
     *
     * @urlParam game string required The game ID or slug. Example: 1
     */
    public function show(string $game): GameResource
    {
        return new GameResource($this->gameService->find($game));
    }

    /**
     * @group Games
     * @unauthenticated
     *
     * Create a game
     *
     * @response 201 scenario="Created" { "data": { "id": 1, "name": "BGMI" } }
     */
    public function store(StoreGameRequest $request): GameResource
    {
        $game = $this->gameService->create(GameDTO::fromRequest($request->validated()));

        return (new GameResource($game))->response()->setStatusCode(201)->getData(true)
            ? new GameResource($game)
            : new GameResource($game);
    }

    /**
     * @group Games
     * @unauthenticated
     *
     * Update a game
     *
     * @urlParam game string required The game ID or slug. Example: 1
     */
    public function update(UpdateGameRequest $request, string $game): GameResource
    {
        return new GameResource($this->gameService->update($game, GameDTO::fromRequest($request->validated())));
    }

    /**
     * @group Games
     * @unauthenticated
     *
     * Delete a game
     *
     * @urlParam game string required The game ID or slug. Example: 1
     * @response 200 scenario="Deleted" { "message": "Game deleted successfully." }
     * @response 422 scenario="Cannot delete" { "message": "Cannot delete game with active tournaments." }
     */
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
