<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\Tournament;

use App\DTOs\SubmitMatchResultsDTO;
use App\Http\Controllers\Controller;
use App\Http\Requests\Tournament\SubmitMatchResultsRequest;
use App\Http\Requests\Tournament\ShowMatchResultsRequest;
use App\Http\Requests\Tournament\DeleteMatchResultsRequest;
use App\Http\Resources\Tournament\MatchResultsResource;
use App\Services\MatchResultService;
use Illuminate\Http\JsonResponse;

class MatchResultController extends Controller
{
    public function __construct(
        private readonly MatchResultService $service,
    ) {}

    /**
     * @group Tournament Matches
     * @authenticated
     *
     * Submit Match Results
     *
     * Records final scoreboard, calculating placement and kill points. Organizer only.
     */
    public function store(SubmitMatchResultsRequest $request): JsonResponse
    {
        $dto = SubmitMatchResultsDTO::fromArray($request->validated(), (int) $request->validated('match_id'));

        $this->service->submitResults($dto);

        return response()->json([
            'success' => true,
            'message' => 'Match results submitted successfully.',
        ], 201);
    }

    /**
     * @group Tournament Matches
     * @authenticated
     *
     * Show Match Results
     *
     * Returns final standings and player details for a match.
     */
    public function show(ShowMatchResultsRequest $request): JsonResponse
    {
        $matchId = (int) $request->validated('match_id');
        $results = $this->service->getResults($matchId);

        return response()->json([
            'success' => true,
            'data'    => MatchResultsResource::collection($results),
        ]);
    }

    /**
     * @group Tournament Matches
     * @authenticated
     *
     * Delete Match Results
     *
     * Resets match status and clears points. Organizer only.
     */
    public function destroy(DeleteMatchResultsRequest $request): JsonResponse
    {
        $matchId = (int) $request->validated('match_id');

        $this->service->deleteResults($matchId);

        return response()->json([
            'success' => true,
            'message' => 'Match results deleted successfully.',
        ]);
    }
}
