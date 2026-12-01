<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Enums\ObsLayoutMode;
use App\Enums\ObsLeaderboardScope;
use App\Repositories\Contracts\LiveMatchScoreRepositoryInterface;
use App\Services\LiveLeaderboardService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response as InertiaResponse;

class ObsOverlayController extends Controller
{
    public function __construct(
        private readonly LiveMatchScoreRepositoryInterface $repository,
        private readonly LiveLeaderboardService $liveLeaderboardService,
    ) {}

    public function show(Request $request, string $token): InertiaResponse
    {
        $tournament = $this->repository->findTournamentByObsToken($token);
        abort_if($tournament === null, 404, 'OBS overlay link not found.');

        $scope    = ObsLeaderboardScope::tryFrom((string) $request->query('scope', 'tournament'))
            ?? ObsLeaderboardScope::Tournament;
        $targetId = (int) $request->query('target_id', $tournament->id);
        $matchId  = $request->filled('match_id') ? (int) $request->query('match_id') : null;
        $layout   = ObsLayoutMode::tryFrom((string) $request->query('layout', 'side'))
            ?? ObsLayoutMode::Side;
        $side     = $request->query('side') === 'left' ? 'left' : 'right';

        $standings = $this->liveLeaderboardService->getScopeStandings($tournament, $scope, $targetId, $matchId);

        return Inertia::render('Obs/Overlay', [
            'obsToken'     => $token,
            'initialData'  => $standings,
            'scope'        => $scope->value,
            'targetId'     => $targetId,
            'matchId'      => $matchId,
            'layout'       => $layout->value,
            'side'         => $side,
            'pusherConfig' => [
                'enabled' => config('broadcasting.default') === 'pusher'
                    && ! empty(config('broadcasting.connections.pusher.key')),
                'key'     => config('broadcasting.connections.pusher.key'),
                'cluster' => config('broadcasting.connections.pusher.options.cluster', 'ap2'),
            ],
        ]);
    }

    public function data(Request $request, string $token): JsonResponse
    {
        $tournament = $this->repository->findTournamentByObsToken($token);
        abort_if($tournament === null, 404, 'OBS overlay link not found.');

        $scope    = ObsLeaderboardScope::tryFrom((string) $request->query('scope', 'tournament'))
            ?? ObsLeaderboardScope::Tournament;
        $targetId = (int) $request->query('target_id', $tournament->id);
        $matchId  = $request->filled('match_id') ? (int) $request->query('match_id') : null;

        return response()->json(
            $this->liveLeaderboardService->getScopeStandings($tournament, $scope, $targetId, $matchId)
        );
    }
}

