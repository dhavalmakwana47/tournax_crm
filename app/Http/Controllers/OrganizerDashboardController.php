<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Http\Resources\Tournament\TournamentParticipationRequestResource;
use App\Http\Resources\Tournament\TournamentResource;
use App\Services\OrganizerDashboardService;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response as InertiaResponse;

class OrganizerDashboardController extends Controller
{
    public function __construct(
        private readonly OrganizerDashboardService $dashboardService,
    ) {}

    /**
     * Display the organizer dashboard with scoped live stats, pending requests, and match operations.
     */
    public function __invoke(Request $request): InertiaResponse
    {
        $overview = $this->dashboardService->getOverview((int) $request->user()->id);

        return Inertia::render('Organizer/Dashboard', [
            'tournaments'                 => TournamentResource::collection($overview['tournaments']),
            'pendingRequests'             => TournamentParticipationRequestResource::collection($overview['pendingRequests']),
            'actionableMatches'           => $overview['actionableMatches'],
            'openRegistrationTournaments' => $overview['openRegistrationTournaments'],
            'organizationSummary'         => $overview['organizationSummary'],
            'stats'                       => $overview['stats'],
        ]);
    }
}
