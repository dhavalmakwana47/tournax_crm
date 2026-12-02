<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Services\Player\PlayerParticipationRequestService;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class PlayerRequestsController extends Controller
{
    public function __construct(
        private readonly PlayerParticipationRequestService $requestService,
    ) {}

    public function __invoke(Request $request): Response
    {
        $user = $request->user();
        $initialFilter = strtolower(trim((string) $request->query('status', 'all')));

        if (! in_array($initialFilter, ['all', 'pending', 'approved', 'rejected'], true)) {
            $initialFilter = 'all';
        }

        $initialRef = strtoupper(trim((string) $request->query('ref', '')));

        return Inertia::render('Player/Requests', [
            'tracker'       => $this->requestService->buildTracker((int) $user->id),
            'initialStatus' => $initialFilter,
            'initialSearch' => $initialRef,
        ]);
    }
}

