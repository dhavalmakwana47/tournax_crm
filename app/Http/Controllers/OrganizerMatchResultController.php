<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\DTOs\SubmitMatchResultsDTO;
use App\Exceptions\MatchException;
use App\Http\Requests\Tournament\DeleteMatchResultsRequest;
use App\Http\Requests\Tournament\SubmitMatchResultsRequest;
use App\Repositories\Contracts\MatchRepositoryInterface;
use App\Services\MatchResultService;
use App\Services\Player\PlayerNotificationService;
use Illuminate\Http\RedirectResponse;

class OrganizerMatchResultController extends Controller
{
    public function __construct(
        private readonly MatchResultService $service,
        private readonly MatchRepositoryInterface $matchRepository,
        private readonly PlayerNotificationService $notificationService,
    ) {}

    /**
     * Submit or update match results and recalculate leaderboards.
     */
    public function store(SubmitMatchResultsRequest $request): RedirectResponse
    {
        $matchId = (int) $request->validated('match_id');
        $match = $this->matchRepository->findById($matchId);
        $match->loadMissing('group.round.stage');

        $dto = SubmitMatchResultsDTO::fromArray($request->validated(), $matchId);

        try {
            $this->service->submitResults($dto);
            $this->notificationService->notifyResultsUploaded($match);
        } catch (MatchException $e) {
            return back()->with('error', $e->getMessage());
        }

        return redirect()
            ->route('organizer.tournaments.show', $match->group->round->stage->tournament_id)
            ->with('success', 'Match results saved and leaderboards updated!');
    }

    /**
     * Clear recorded match results and revert match status.
     */
    public function destroy(DeleteMatchResultsRequest $request): RedirectResponse
    {
        $matchId = (int) $request->validated('match_id');
        $match = $this->matchRepository->findById($matchId);
        $match->loadMissing('group.round.stage');

        $this->service->deleteResults($matchId);

        return redirect()
            ->route('organizer.tournaments.show', $match->group->round->stage->tournament_id)
            ->with('success', 'Match results reset and leaderboards recalculated.');
    }
}

