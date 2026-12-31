<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Enums\MatchStatus;
use App\Enums\ObsLayoutMode;
use App\Enums\ObsLeaderboardScope;
use App\Enums\ObsOverlayLayer;
use App\Repositories\Contracts\LiveMatchScoreRepositoryInterface;
use App\Services\LiveLeaderboardService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response as InertiaResponse;

class ObsOverlayController extends Controller
{
    private const ALLOWED_POSITIONS = ['top', 'center', 'bottom'];

    private const ALLOWED_ALERT_STYLES = ['crest', 'strike', 'shield', 'winter'];

    public function __construct(
        private readonly LiveMatchScoreRepositoryInterface $repository,
        private readonly LiveLeaderboardService $liveLeaderboardService,
    ) {}

    public function show(Request $request, string $token): InertiaResponse
    {
        $context    = $this->resolveOverlayData($request, $token);
        $layout     = ObsLayoutMode::tryFrom((string) $request->query('layout', 'side'))
            ?? ObsLayoutMode::Side;
        $side       = $request->query('side') === 'left' ? 'left' : 'right';
        $layer      = ObsOverlayLayer::tryFrom((string) $request->query('layer', ''));
        $rawPos     = (string) $request->query('position', 'top');
        $position   = in_array($rawPos, self::ALLOWED_POSITIONS, true) ? $rawPos : 'top';
        $rawStyle   = (string) $request->query('style', 'crest');
        $alertStyle = in_array($rawStyle, self::ALLOWED_ALERT_STYLES, true) ? $rawStyle : 'crest';
        $duration   = max(3, min(15, (int) $request->query('duration', 5)));
        $demo       = $request->boolean('demo', false);

        return Inertia::render('Obs/Overlay', [
            'obsToken'     => $token,
            'initialData'  => $context['standings'],
            'channelName'  => $context['channel_name'],
            'scope'        => $context['scope']->value,
            'targetId'     => $context['target_id'],
            'matchId'      => $context['match_id'],
            'layout'       => $layout->value,
            'side'         => $side,
            'layer'        => $layer?->value,
            'position'     => $position,
            'alertStyle'   => $alertStyle,
            'duration'     => $duration,
            'demo'         => $demo,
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
        $context = $this->resolveOverlayData($request, $token);

        return response()->json($context['standings']);
    }

    /** @return array{standings: array<string, mixed>, channel_name: string, scope: ObsLeaderboardScope, target_id: int, match_id: ?int} */
    private function resolveOverlayData(Request $request, string $token): array
    {
        $tournament = $this->repository->findTournamentByObsToken($token);
        if ($tournament !== null) {
            $scope    = ObsLeaderboardScope::tryFrom((string) $request->query('scope', 'tournament'))
                ?? ObsLeaderboardScope::Tournament;
            $targetId = (int) $request->query('target_id', $tournament->id);
            $matchId  = $request->filled('match_id') ? (int) $request->query('match_id') : null;

            $this->assertMatchIsLiveForObs(
                $tournament->id,
                $scope === ObsLeaderboardScope::Match ? $targetId : $matchId,
            );

            return [
                'standings'    => $this->liveLeaderboardService->getScopeStandings($tournament, $scope, $targetId, $matchId),
                'channel_name' => "obs.tournament.{$tournament->id}",
                'scope'        => $scope,
                'target_id'    => $targetId,
                'match_id'     => $matchId,
            ];
        }

        $series = $this->repository->findScrimSeriesByObsToken($token);
        abort_if($series === null, 404, 'OBS overlay link not found.');

        $rawScope = ObsLeaderboardScope::tryFrom((string) $request->query('scope', 'match'))
            ?? ObsLeaderboardScope::Match;
        $scope    = $rawScope === ObsLeaderboardScope::Match
            ? ObsLeaderboardScope::Match
            : ObsLeaderboardScope::Group;
        $matchId  = $request->filled('match_id') ? (int) $request->query('match_id') : null;
        $targetId = (int) $request->query('target_id', $matchId ?? 0);

        $this->assertScrimMatchIsLiveForObs(
            $series->id,
            $scope === ObsLeaderboardScope::Match ? $targetId : $matchId,
        );

        return [
            'standings'    => $this->liveLeaderboardService->getScrimScopeStandings($series, $scope, $targetId, $matchId),
            'channel_name' => "obs.scrim.{$series->id}",
            'scope'        => $scope,
            'target_id'    => $targetId,
            'match_id'     => $matchId,
        ];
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

    private function assertScrimMatchIsLiveForObs(int $seriesId, ?int $matchId): void
    {
        if ($matchId === null) {
            return;
        }

        $match = $this->repository->findMatchInScrimSeries($seriesId, $matchId);
        abort_if($match === null, 404, 'Match not found in this scrim series.');
        abort_if(
            $match->status !== MatchStatus::Live,
            403,
            'This OBS live overlay link is only available while the match is live.'
        );
    }
}

