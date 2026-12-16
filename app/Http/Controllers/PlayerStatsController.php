<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\DTOs\Player\UpsertGameProfileDTO;
use App\Http\Requests\Player\UpsertGameProfileRequest;
use App\Services\Player\PlayerStatsService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class PlayerStatsController extends Controller
{
    public function __construct(
        private readonly PlayerStatsService $statsService,
    ) {}

    public function index(Request $request): Response
    {
        $breakdownPage = max(1, (int) $request->query('b_page', 1));
        $awardsPage = max(1, (int) $request->query('a_page', 1));
        $historyPage = max(1, (int) $request->query('h_page', 1));

        return Inertia::render('Player/Stats', [
            'statsData' => $this->statsService->buildStatsPage(
                (int) $request->user()->id,
                $breakdownPage,
                $awardsPage,
                $historyPage,
            ),
            'filters' => [
                'b_page' => $breakdownPage,
                'a_page' => $awardsPage,
                'h_page' => $historyPage,
            ],
        ]);
    }

    public function upsertGameProfile(UpsertGameProfileRequest $request): RedirectResponse
    {
        $dto = UpsertGameProfileDTO::fromArray($request->validated());
        $saved = $this->statsService->saveGameProfile((int) $request->user()->id, $dto);
        $gameName = $saved->game?->name ?? 'Game';

        return back()->with('success', "Default {$gameName} UID ({$saved->game_uid}) saved to your player profile.");
    }

    public function destroyGameProfile(Request $request, int $gameProfile): RedirectResponse
    {
        $this->statsService->deleteGameProfile((int) $request->user()->id, $gameProfile);

        return back()->with('success', 'Saved Game UID removed.');
    }
}
