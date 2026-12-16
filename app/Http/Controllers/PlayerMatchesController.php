<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Services\Player\PlayerMatchesService;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class PlayerMatchesController extends Controller
{
    private const PER_PAGE = 10;

    public function __construct(
        private readonly PlayerMatchesService $matchesService,
    ) {}

    public function __invoke(Request $request): Response
    {
        $status = strtolower(trim((string) $request->query('status', 'all')));
        if (! in_array($status, ['all', 'live', 'upcoming', 'completed'], true)) {
            $status = 'all';
        }

        $type = strtolower(trim((string) $request->query('type', 'all')));
        if (! in_array($type, ['all', 'tournament', 'scrim'], true)) {
            $type = 'all';
        }

        $action = strtolower(trim((string) $request->query('action', 'all')));
        if (! in_array($action, ['all', 'check_in', 'room_ready', 'proof', 'dispute'], true)) {
            $action = 'all';
        }

        $gameId = (int) $request->query('game', 0);
        $search = trim((string) $request->query('q', ''));
        $page = max(1, (int) $request->query('page', 1));
        $focusedMatchId = (int) $request->query('match', 0);

        return Inertia::render('Player/Matches', [
            'matchCenter' => $this->matchesService->buildMatchesPage(
                (int) $request->user()->id,
                $status,
                $search,
                $page,
                self::PER_PAGE,
                $focusedMatchId > 0 ? $focusedMatchId : null,
                $type,
                $gameId > 0 ? $gameId : null,
                $action,
            ),
            'filters' => [
                'status' => $status,
                'type' => $type,
                'action' => $action,
                'game' => $gameId > 0 ? $gameId : null,
                'q' => $search,
                'page' => $page,
            ],
            'initialFilter' => $status,
            'focusedMatchId' => $focusedMatchId > 0 ? $focusedMatchId : null,
        ]);
    }
}
