<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\DTOs\LiveMatch\LiveScoreActionDTO;
use App\Exceptions\LiveScoreException;
use App\Exceptions\PlanQuotaException;
use App\Http\Requests\Tournament\LiveScoreActionRequest;
use App\Http\Requests\Tournament\LiveScoreStateGuardRequest;
use App\Repositories\Contracts\LiveMatchScoreRepositoryInterface;
use App\Services\LiveMatchScoreService;
use App\Services\PlanQuotaService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response as InertiaResponse;

class OrganizerLiveMatchController extends Controller
{
    public function __construct(
        private readonly LiveMatchScoreService $liveService,
        private readonly LiveMatchScoreRepositoryInterface $repository,
        private readonly PlanQuotaService $planQuotaService,
    ) {}

    public function show(Request $request, int $match): InertiaResponse|RedirectResponse
    {
        $matchModel = $this->authorizeMatchOwner($request, $match);
        $isScrim    = $matchModel->isScrimMatch();
        $tournament = $isScrim ? null : $matchModel->group->round->stage->tournament;
        $series     = $isScrim ? $matchModel->scrimSession->series : null;
        $backUrl    = $isScrim
            ? route('organizer.scrims.show', ['scrim' => $series->id, 'tab' => 'matches'])
            : route('organizer.tournaments.show', ['tournament' => $tournament->id, 'tab' => 'matches']);

        try {
            $this->assertLiveScorerAccess((int) $request->user()->id);
        } catch (PlanQuotaException $e) {
            return redirect($backUrl)
                ->with('error', $e->getMessage())
                ->with('upgrade_required', true);
        }

        if ($isScrim) {
            $this->repository->loadScrimSessionsForLiveScorer($series, (int) $matchModel->scrim_session_id);
        } else {
            $tournament->load([
                'stages' => fn ($s) => $s->orderBy('order')->with([
                    'rounds' => fn ($r) => $r->orderBy('round_number')->with([
                        'groups' => fn ($g) => $g->orderBy('display_order')->with([
                            'matches' => fn ($m) => $m->orderBy('match_number'),
                        ]),
                    ]),
                ]),
            ]);
        }

        try {
            $panel = $this->liveService->getPanelState($matchModel->id, (int) $request->user()->id);
            $setupError = null;
        } catch (LiveScoreException $e) {
            $obsToken   = $isScrim
                ? $this->repository->ensureScrimObsToken($series)
                : $this->repository->ensureTournamentObsToken($tournament);
            $maxPlayers = $isScrim
                ? match ($series->mode?->value ?? 'squad') {
                    'solo' => 1,
                    'duo'  => 2,
                    default => 4,
                }
                : min(4, max(1, (int) ($tournament->max_players_per_team ?: 4)));

            $panel = [
                'match'                 => $matchModel,
                'tournament'            => $tournament,
                'scrim_series'          => $series,
                'is_scrim'              => $isScrim,
                'obs_token'             => $obsToken,
                'max_players'           => $maxPlayers,
                'kill_multiplier'       => 1.0,
                'placement_rules'       => [],
                'live_scores'           => [],
                'preview'               => ['standings' => []],
                'has_submitted_results' => $matchModel->results->isNotEmpty(),
            ];
            $setupError = $e->getMessage();
        }

        return Inertia::render('Organizer/Matches/LiveScorer', [
            'match'               => $panel['match'],
            'tournament'          => $tournament,
            'scrimSeries'         => $series,
            'isScrim'             => $isScrim,
            'backUrl'             => $backUrl,
            'obsToken'            => $panel['obs_token'],
            'maxPlayers'          => $panel['max_players'],
            'killMultiplier'      => $panel['kill_multiplier'],
            'placementRules'      => $panel['placement_rules'],
            'liveScores'          => $panel['live_scores'],
            'preview'             => $panel['preview'],
            'hasSubmittedResults' => $panel['has_submitted_results'],
            'liveVersion'         => (int) ($panel['live_version'] ?? ($panel['match']->live_version ?? 0)),
            'setupError'          => $setupError,
            'pusherConfig'        => $this->pusherPublicConfig(),
        ]);
    }

    public function state(Request $request, int $match): JsonResponse
    {
        $matchModel = $this->authorizeMatchOwner($request, $match);

        try {
            $this->assertLiveScorerAccess((int) $request->user()->id);
            $state = $this->liveService->getSyncState($matchModel->id);

            return response()->json([
                'success'               => true,
                'match_status'          => $state['match_status'],
                'live_version'          => $state['live_version'],
                'has_submitted_results' => $state['has_submitted_results'],
                'live_scores'           => $state['live_scores'],
                'preview'               => $state['preview'],
            ]);
        } catch (LiveScoreException|PlanQuotaException $e) {
            return $this->jsonExceptionResponse($e);
        }
    }

    public function loadSubmitted(LiveScoreStateGuardRequest $request, int $match): JsonResponse
    {
        $matchModel = $this->authorizeMatchOwner($request, $match);

        try {
            $this->assertLiveScorerAccess((int) $request->user()->id);
            $result = $this->liveService->loadSubmittedResults(
                $matchModel->id,
                (int) $request->user()->id,
                $request->expectedVersion(),
            );

            return response()->json([
                'success'               => true,
                'live_scores'           => $result['live_scores'],
                'preview'               => $result['preview'],
                'live_version'          => $result['live_version'],
                'match_status'          => $result['match_status'],
                'has_submitted_results' => $result['has_submitted_results'],
            ]);
        } catch (LiveScoreException|PlanQuotaException $e) {
            return $this->jsonExceptionResponse($e);
        }
    }

    public function start(LiveScoreStateGuardRequest $request, int $match): JsonResponse
    {
        $matchModel = $this->authorizeMatchOwner($request, $match);

        try {
            $this->assertLiveScorerAccess((int) $request->user()->id);
            $result = $this->liveService->startLiveScoring(
                $matchModel->id,
                (int) $request->user()->id,
                $request->expectedVersion(),
            );

            return response()->json([
                'success'               => true,
                'live_scores'           => $result['live_scores'],
                'preview'               => $result['preview'],
                'live_version'          => $result['live_version'],
                'match_status'          => $result['match_status'],
                'has_submitted_results' => $result['has_submitted_results'],
            ]);
        } catch (LiveScoreException|PlanQuotaException $e) {
            return $this->jsonExceptionResponse($e);
        }
    }

    public function update(LiveScoreActionRequest $request, int $match): JsonResponse
    {
        $matchModel = $this->authorizeMatchOwner($request, $match);
        $dto = LiveScoreActionDTO::fromArray($request->validated(), $matchModel->id, (int) $request->user()->id);

        try {
            $this->assertLiveScorerAccess((int) $request->user()->id);
            $result = $this->liveService->applyAction($dto);

            return response()->json([
                'success'      => true,
                'live_scores'  => $result['live_scores'],
                'preview'      => $result['preview'],
                'live_version' => $result['live_version'],
                'match_status' => $result['match_status'],
            ]);
        } catch (LiveScoreException|PlanQuotaException $e) {
            return $this->jsonExceptionResponse($e);
        }
    }

    public function reset(LiveScoreStateGuardRequest $request, int $match): JsonResponse
    {
        $matchModel = $this->authorizeMatchOwner($request, $match);

        try {
            $this->assertLiveScorerAccess((int) $request->user()->id);
            $result = $this->liveService->resetLiveScores(
                $matchModel->id,
                (int) $request->user()->id,
                $request->expectedVersion(),
            );

            return response()->json([
                'success'      => true,
                'live_scores'  => $result['live_scores'],
                'preview'      => $result['preview'],
                'live_version' => $result['live_version'],
                'match_status' => $result['match_status'],
            ]);
        } catch (LiveScoreException|PlanQuotaException $e) {
            return $this->jsonExceptionResponse($e);
        }
    }

    public function finalize(LiveScoreStateGuardRequest $request, int $match): RedirectResponse
    {
        $matchModel = $this->authorizeMatchOwner($request, $match);
        $isScrim    = $matchModel->isScrimMatch();

        try {
            $this->assertLiveScorerAccess((int) $request->user()->id);
            $this->liveService->finalizeOfficialResult(
                $matchModel->id,
                (int) $request->user()->id,
                $request->expectedVersion(),
            );

            if ($isScrim) {
                $seriesId = (int) $matchModel->scrimSession->scrim_series_id;

                return redirect()
                    ->route('organizer.scrims.show', ['scrim' => $seriesId, 'tab' => 'standings'])
                    ->with('success', 'Official match results saved and scrim standings updated!');
            }

            $tournamentId = (int) $matchModel->group->round->stage->tournament_id;

            return redirect()
                ->route('organizer.tournaments.show', ['tournament' => $tournamentId, 'tab' => 'leaderboards'])
                ->with('success', 'Official match results saved and all 5-level leaderboards recalculated!');
        } catch (PlanQuotaException $e) {
            return back()->with('error', $e->getMessage())->with('upgrade_required', true);
        } catch (LiveScoreException $e) {
            return back()->with('error', $e->getMessage());
        }
    }

    private function jsonExceptionResponse(LiveScoreException|PlanQuotaException $e): JsonResponse
    {
        $payload = [
            'success' => false,
            'message' => $e->getMessage(),
        ];

        if ($e instanceof LiveScoreException && $e->getMeta() !== []) {
            $payload = array_merge($payload, $e->getMeta());
        }

        return response()->json($payload, $e->getStatusCode());
    }

    private function assertLiveScorerAccess(int $userId): void
    {
        $this->planQuotaService->assertFeatureEnabled(
            $userId,
            'allow_live_scorer',
            'Live Match Scorer & OBS Broadcast Overlay',
        );
    }

    private function authorizeMatchOwner(Request $request, int $matchId): \App\Models\GameMatch
    {
        $matchModel = $this->repository->findMatchWithContext($matchId);

        $ownerId = $matchModel->isScrimMatch()
            ? (int) ($matchModel->scrimSession?->series?->created_by ?? 0)
            : (int) ($matchModel->group?->round?->stage?->tournament?->created_by ?? 0);

        abort_if(
            $ownerId !== (int) $request->user()->id,
            403,
            'Unauthorized access to this match.'
        );

        return $matchModel;
    }

    /** @return array<string, mixed> */
    private function pusherPublicConfig(): array
    {
        return [
            'enabled' => config('broadcasting.default') === 'pusher'
                && ! empty(config('broadcasting.connections.pusher.key')),
            'key'     => config('broadcasting.connections.pusher.key'),
            'cluster' => config('broadcasting.connections.pusher.options.cluster', 'ap2'),
        ];
    }
}

