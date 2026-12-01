<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Actions\Tournament\GetTournamentLeaderboardsAction;
use App\DTOs\Public\PublicTournamentFilterDTO;
use App\Http\Requests\Public\ListPublicTournamentsRequest;
use App\Http\Resources\Tournament\PublicTournamentDetailResource;
use App\Http\Resources\Tournament\PublicTournamentResource;
use App\Models\Game;
use App\Services\PublicTournamentService;
use Inertia\Inertia;
use Inertia\Response as InertiaResponse;

class PublicTournamentController extends Controller
{
    public function __construct(
        private readonly PublicTournamentService $publicTournamentService,
        private readonly GetTournamentLeaderboardsAction $leaderboardsAction,
    ) {}

    public function index(ListPublicTournamentsRequest $request): InertiaResponse
    {
        $filter = PublicTournamentFilterDTO::fromArray($request->validated());
        $data = $this->publicTournamentService->getShowcaseData($filter);

        return Inertia::render('Tournaments/Index', [
            'tournaments' => PublicTournamentResource::collection($data['tournaments']),
            'counts'      => $data['counts'],
            'games'       => $data['games']->map(static fn (Game $game): array => [
                'id'   => $game->id,
                'name' => $game->name,
            ])->values()->all(),
            'filters'     => [
                'status'  => $filter->status,
                'search'  => $filter->search ?? '',
                'game_id' => $filter->gameId ? (string) $filter->gameId : '',
            ],
        ]);
    }

    public function show(string $slug): InertiaResponse
    {
        $tournament = $this->publicTournamentService->getPublicDetailsBySlug($slug);

        return Inertia::render('Tournaments/Show', [
            'tournament'   => (new PublicTournamentDetailResource($tournament))->resolve(),
            'leaderboards' => $this->leaderboardsAction->handle($tournament),
        ]);
    }
}
