<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\Tournament;

use App\Http\Controllers\Controller;
use App\Http\Requests\Tournament\GetGroupLeaderboardRequest;
use App\Http\Requests\Tournament\GetRoundLeaderboardRequest;
use App\Http\Requests\Tournament\GetStageLeaderboardRequest;
use App\Http\Requests\Tournament\GetTournamentLeaderboardRequest;
use App\Http\Requests\Tournament\GetMatchLeaderboardRequest;
use App\Http\Resources\Tournament\LeaderboardResource;
use App\Services\LeaderboardService;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Log;

class LeaderboardController extends Controller
{
    public function __construct(
        private readonly LeaderboardService $service,
    ) {}

    /**
     * @group Leaderboards
     * @authenticated
     *
     * Get Group Leaderboard
     */
    public function group(GetGroupLeaderboardRequest $request): JsonResponse
    {
        $standings = $this->service->getGroupStandings((int) $request->validated('group_id'));
        Log::info('Group Standings', ['standings' => $standings]);

        return response()->json([
            'success' => true,
            'data'    => LeaderboardResource::collection($standings),
        ]);
    }

    /**
     * @group Leaderboards
     * @authenticated
     *
     * Get Round Leaderboard
     */
    public function round(GetRoundLeaderboardRequest $request): JsonResponse
    {
        $standings = $this->service->getRoundStandings((int) $request->validated('round_id'));

        return response()->json([
            'success' => true,
            'data'    => LeaderboardResource::collection($standings),
        ]);
    }

    /**
     * @group Leaderboards
     * @authenticated
     *
     * Get Stage Leaderboard
     */
    public function stage(GetStageLeaderboardRequest $request): JsonResponse
    {
        $standings = $this->service->getStageStandings((int) $request->validated('stage_id'));

        return response()->json([
            'success' => true,
            'data'    => LeaderboardResource::collection($standings),
        ]);
    }

    /**
     * @group Leaderboards
     * @authenticated
     *
     * Get Tournament Leaderboard
     */
    public function tournament(GetTournamentLeaderboardRequest $request): JsonResponse
    {
        $standings = $this->service->getTournamentStandings((int) $request->validated('tournament_id'));

        return response()->json([
            'success' => true,
            'data'    => LeaderboardResource::collection($standings),
        ]);
    }

    /**
     * @group Leaderboards
     * @authenticated
     *
     * Get Match Leaderboard
     */
    public function match(GetMatchLeaderboardRequest $request): JsonResponse
    {
        $standings = $this->service->getMatchStandings((int) $request->validated('match_id'));

        return response()->json([
            'success' => true,
            'data'    => LeaderboardResource::collection($standings),
        ]);
    }
}
