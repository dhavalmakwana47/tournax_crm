<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Services\Player\PlayerDashboardService;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class PlayerDashboardController extends Controller
{
    public function __construct(
        private readonly PlayerDashboardService $dashboardService,
    ) {}

    public function __invoke(Request $request): Response
    {
        $user = $request->user();
        $focusedTournamentId = (int) $request->query('tournament', 0);

        return Inertia::render('Player/Dashboard', [
            'dashboard'           => $this->dashboardService->buildDashboard((int) $user->id),
            'focusedTournamentId' => $focusedTournamentId > 0 ? $focusedTournamentId : null,
        ]);
    }
}

