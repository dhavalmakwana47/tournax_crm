<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Enums\MatchStatus;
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

        $this->assertMatchIsLiveForObs(
            $tournament->id,
            $scope === ObsLeaderboardScope::Match ? $targetId : $matchId,
        );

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

        $this->assertMatchIsLiveForObs(
            $tournament->id,
            $scope === ObsLeaderboardScope::Match ? $targetId : $matchId,
        );

        return response()->json(
            $this->liveLeaderboardService->getScopeStandings($tournament, $scope, $targetId, $matchId)
        );
    }

    private function assertMatchIsLiveForObs(int $tournamentId, ?int $matchId): void
    {
        if ($matchId === null) {
            return;
        }

        $match = $this->repository->findMatchInTournament($tournamentId, $matchId);
        abort_if($match === null, 404, 'Match not found in this tournament.');
        abort_if(
            $match->status !== MatchStatus::Live,
            403,
            'This OBS live overlay link is only available while the match is live.'
        );
    }
}

