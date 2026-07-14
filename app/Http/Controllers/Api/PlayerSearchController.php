<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\Tournament\PlayerSearchRequest;
use App\Http\Resources\PlayerSearchResource;
use App\Repositories\Contracts\UserRepositoryInterface;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Log;

class PlayerSearchController extends Controller
{
    public function __construct(
        private readonly UserRepositoryInterface $repository,
    ) {}

    /**
     * @group Players
     * @authenticated
     *
     * Search players
     *
     * Searches registered users by name or username. Used for the Add Player dropdown.
     *
     * @queryParam q string required Search query (min 2 chars). Example: john
     *
     * @response 200 scenario="Success" {
     *   "success": true,
     *   "data": [{"id": 1, "name": "John", "username": "john123", "email": "john@example.com"}]
     * }
     */
    public function __invoke(PlayerSearchRequest $request): JsonResponse
    {
        $users = $this->repository->searchPlayers($request->validated('q'));
        Log::info('Player search results', ['query' => $request->validated('q'), 'results' => $users]);

        return response()->json([
            'success' => true,
            'data'    => PlayerSearchResource::collection($users),
        ]);
    }
}
