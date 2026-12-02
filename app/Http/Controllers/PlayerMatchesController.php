<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Services\Player\PlayerMatchesService;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class PlayerMatchesController extends Controller
{
    public function __construct(
        private readonly PlayerMatchesService $matchesService,
    ) {}

    public function __invoke(Request $request): Response
    {
        $initialFilter = strtolower(trim((string) $request->query('status', 'all')));

        if (! in_array($initialFilter, ['all', 'live', 'upcoming', 'completed'], true)) {
            $initialFilter = 'all';
        }

        $focusedMatchId = (int) $request->query('match', 0);

        return Inertia::render('Player/Matches', [
            'matchCenter'    => $this->matchesService->buildMatchesPage((int) $request->user()->id),
            'initialFilter'  => $initialFilter,
            'focusedMatchId' => $focusedMatchId > 0 ? $focusedMatchId : null,
        ]);
    }
}

