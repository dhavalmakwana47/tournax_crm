<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Actions\Tournament\GetTournamentLeaderboardsAction;
use App\Actions\Tournament\GetTournamentPlayerLeaderboardsAction;
use App\DTOs\Public\PublicTournamentFilterDTO;
use App\Http\Requests\Public\ListPublicTournamentsRequest;
use App\Http\Resources\Tournament\PublicStageDetailResource;
use App\Http\Resources\Tournament\PublicTournamentDetailResource;
use App\Http\Resources\Tournament\PublicTournamentResource;
use App\Models\Game;
use App\Services\PublicScrimService;
use App\Services\PublicTournamentService;
use App\Services\Seo\SeoService;
use App\Services\TournamentPollService;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Inertia\Inertia;
use Inertia\Response as InertiaResponse;

class PublicTournamentController extends Controller
{
    public function __construct(
        private readonly PublicTournamentService $publicTournamentService,
        private readonly PublicScrimService $publicScrimService,
        private readonly GetTournamentLeaderboardsAction $leaderboardsAction,
        private readonly GetTournamentPlayerLeaderboardsAction $playerLeaderboardsAction,
        private readonly SeoService $seoService,
        private readonly TournamentPollService $pollService,
    ) {}

    public function index(ListPublicTournamentsRequest $request): InertiaResponse
    {
        $filter = PublicTournamentFilterDTO::fromArray($request->validated());

        return $this->renderShowcase($filter);
    }

    public function byGame(ListPublicTournamentsRequest $request, string $slug): InertiaResponse
    {
        $activeGame = $this->publicTournamentService->findActiveGameBySlug($slug);
        $validated = array_merge($request->validated(), ['game_id' => $activeGame->id]);
        $filter = PublicTournamentFilterDTO::fromArray($validated);

        return $this->renderShowcase($filter, $activeGame);
    }

    public function show(Request $request, string $slug): InertiaResponse
    {
        $tournament = $this->publicTournamentService->getPublicDetailsBySlug($slug);
        $guestToken = $request->cookie(PublicTournamentPollController::VOTER_COOKIE_NAME);

        if ($request->user() === null && empty($guestToken)) {
            $guestToken = Str::random(32);
            cookie()->queue(
                PublicTournamentPollController::VOTER_COOKIE_NAME,
                $guestToken,
                60 * 24 * 90,
                '/',
                null,
                false,
                true,
                false,
                'lax',
            );
        }

        $voterKey = $this->pollService->resolveVoterKey(
            $request->user()?->id,
            is_string($guestToken) ? $guestToken : null,
            $request->ip(),
        );

        return Inertia::render('Tournaments/Show', [
            'tournament'        => (new PublicTournamentDetailResource($tournament))->resolve(),
            'leaderboards'       => $this->leaderboardsAction->handle($tournament),
            'playerLeaderboards' => $this->playerLeaderboardsAction->handle($tournament),
            'polls'             => $this->pollService->listForPublic($tournament, $request->user()?->id, $voterKey),
            'initialTab'        => $request->query('tab', 'format'),
            'hostedEventsCount' => $this->publicTournamentService->countHostedEvents($tournament->created_by),
        ])->with('seo', $seo = $this->seoService->forTournamentDetail($tournament))->withViewData('seo', $seo);
    }

    public function stageDetails(string $slug, int $stage): PublicStageDetailResource
    {
        return new PublicStageDetailResource(
            $this->publicTournamentService->getPublicStageDetails($slug, $stage),
        );
    }

    private function renderShowcase(PublicTournamentFilterDTO $filter, ?Game $activeGame = null): InertiaResponse
    {
        $type = request()->string('type')->toString() ?: 'tournaments';
        if (! in_array($type, ['tournaments', 'scrims'], true)) {
            $type = 'tournaments';
        }

        $data = $this->publicTournamentService->getShowcaseData($filter);
        $scrimData = $this->publicScrimService->listShowcase(
            $filter->search,
            $filter->gameId ?? ($activeGame?->id),
        );

        return Inertia::render('Tournaments/Index', [
            'type'        => $type,
            'tournaments' => PublicTournamentResource::collection($data['tournaments']),
            'scrims'      => $scrimData['series'],
            'scrimCounts' => $scrimData['counts'],
            'counts'      => $data['counts'],
            'games'       => $data['games']->map(static fn (Game $game): array => [
                'id'   => $game->id,
                'name' => $game->name,
                'slug' => $game->slug,
            ])->values()->all(),
            'activeGame'  => $activeGame ? [
                'id'   => $activeGame->id,
                'name' => $activeGame->name,
                'slug' => $activeGame->slug,
            ] : null,
            'filters'     => [
                'type'    => $type,
                'status'  => $filter->status,
                'search'  => $filter->search ?? '',
                'game_id' => $filter->gameId ? (string) $filter->gameId : '',
            ],
        ])->with('seo', $seo = $this->seoService->forTournamentsIndex($activeGame))->withViewData('seo', $seo);
    }
}
