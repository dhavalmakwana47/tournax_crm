<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Actions\Tournament\ListMyTournamentsAction;
use App\Http\Resources\Tournament\TournamentResource;
use App\Repositories\Contracts\TournamentRepositoryInterface;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response as InertiaResponse;

class OrganizerDashboardController extends Controller
{
    public function __construct(
        private readonly ListMyTournamentsAction      $listAction,
        private readonly TournamentRepositoryInterface $repository,
    ) {}

    /**
     * Display the organizer dashboard with live stats and recent tournaments.
     */
    public function __invoke(Request $request): InertiaResponse
    {
        $userId = (int) $request->user()->id;

        $recentTournaments = $this->listAction->handle($userId, 5, null, ['settings', 'game', 'stages']);

        $activeTournaments = $this->repository->countByUser($userId, ['live', 'published']);
        $totalTournaments  = $this->repository->countByUser($userId);

        return Inertia::render('Organizer/Dashboard', [
            'tournaments' => TournamentResource::collection($recentTournaments),
            'stats'       => [
                'activeTournaments' => $activeTournaments,
                'totalTournaments'  => $totalTournaments,
            ],
        ]);
    }
}
