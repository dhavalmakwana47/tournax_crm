<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\DTOs\LiveMatch\LiveScoreActionDTO;
use App\Exceptions\LiveScoreException;
use App\Http\Requests\Tournament\LiveScoreActionRequest;
use App\Repositories\Contracts\LiveMatchScoreRepositoryInterface;
use App\Services\LiveMatchScoreService;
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
    ) {}

    public function show(Request $request, int $match): InertiaResponse
    {
        $matchModel = $this->authorizeMatchOwner($request, $match);
        $tournament = $matchModel->group->round->stage->tournament;
        $tournament->load([
            'stages' => fn ($s) => $s->orderBy('order')->with([
                'rounds' => fn ($r) => $r->orderBy('round_number')->with([
                    'groups' => fn ($g) => $g->orderBy('display_order')->with([
                        'matches' => fn ($m) => $m->orderBy('match_number'),
                    ]),
                ]),
            ]),
        ]);

        try {
            $panel = $this->liveService->getPanelState($matchModel->id, (int) $request->user()->id);
            $setupError = null;
        } catch (LiveScoreException $e) {
            $panel = [
                'match'           => $matchModel,
                'tournament'      => $tournament,
                'obs_token'       => $this->repository->ensureTournamentObsToken($tournament),
                'max_players'     => min(4, max(1, (int) ($tournament->max_players_per_team ?: 4))),
                'kill_multiplier' => 1.0,
                'placement_rules' => [],
                'live_scores'           => [],
                'preview'               => ['standings' => []],
                'has_submitted_results' => $matchModel->results->isNotEmpty(),
            ];
            $setupError = $e->getMessage();
        }

        return Inertia::render('Organizer/Matches/LiveScorer', [
            'match'               => $panel['match'],
            'tournament'          => $tournament,
            'obsToken'            => $panel['obs_token'],
            'maxPlayers'          => $panel['max_players'],
            'killMultiplier'      => $panel['kill_multiplier'],
            'placementRules'      => $panel['placement_rules'],
            'liveScores'          => $panel['live_scores'],
            'preview'             => $panel['preview'],
            'hasSubmittedResults' => $panel['has_submitted_results'],
            'setupError'          => $setupError,
            'pusherConfig'        => $this->pusherPublicConfig(),
        ]);
    }

    public function loadSubmitted(Request $request, int $match): JsonResponse
    {
        $matchModel = $this->authorizeMatchOwner($request, $match);

        try {
            $result = $this->liveService->loadSubmittedResults($matchModel->id, (int) $request->user()->id);

            return response()->json([
                'success'     => true,
                'live_scores' => $result['live_scores'],
                'preview'     => $result['preview'],
            ]);
        } catch (LiveScoreException $e) {
            return response()->json(['success' => false, 'message' => $e->getMessage()], $e->getStatusCode());
        }
    }

    public function start(Request $request, int $match): JsonResponse
    {
        $matchModel = $this->authorizeMatchOwner($request, $match);

        try {
            $this->liveService->startLiveScoring($matchModel->id, (int) $request->user()->id);
            $panel = $this->liveService->getPanelState($matchModel->id, (int) $request->user()->id);

            return response()->json([
                'success'     => true,
                'live_scores' => $panel['live_scores'],
                'preview'     => $panel['preview'],
                'match'       => $panel['match'],
            ]);
        } catch (LiveScoreException $e) {
            return response()->json(['success' => false, 'message' => $e->getMessage()], $e->getStatusCode());
        }
    }

    public function update(LiveScoreActionRequest $request, int $match): JsonResponse
    {
        $matchModel = $this->authorizeMatchOwner($request, $match);
        $dto = LiveScoreActionDTO::fromArray($request->validated(), $matchModel->id, (int) $request->user()->id);

        try {
            $result = $this->liveService->applyAction($dto);

            return response()->json([
                'success'     => true,
                'live_scores' => $result['live_scores'],
                'preview'     => $result['preview'],
            ]);
        } catch (LiveScoreException $e) {
            return response()->json(['success' => false, 'message' => $e->getMessage()], $e->getStatusCode());
        }
    }

    public function reset(Request $request, int $match): JsonResponse
    {
        $matchModel = $this->authorizeMatchOwner($request, $match);
        $result = $this->liveService->resetLiveScores($matchModel->id, (int) $request->user()->id);

        return response()->json([
            'success'     => true,
            'live_scores' => $result['live_scores'],
            'preview'     => $result['preview'],
        ]);
    }

    public function finalize(Request $request, int $match): RedirectResponse
    {
        $matchModel   = $this->authorizeMatchOwner($request, $match);
        $tournamentId = (int) $matchModel->group->round->stage->tournament_id;

        try {
            $this->liveService->finalizeOfficialResult($matchModel->id, (int) $request->user()->id);

            return redirect()
                ->route('organizer.tournaments.show', ['tournament' => $tournamentId, 'tab' => 'leaderboards'])
                ->with('success', 'Official match results saved and all 5-level leaderboards recalculated!');
        } catch (LiveScoreException $e) {
            return back()->with('error', $e->getMessage());
        }
    }

    private function authorizeMatchOwner(Request $request, int $matchId): \App\Models\GameMatch
    {
        $matchModel = $this->repository->findMatchWithContext($matchId);
        abort_if(
            (int) $matchModel->group->round->stage->tournament->created_by !== (int) $request->user()->id,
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

