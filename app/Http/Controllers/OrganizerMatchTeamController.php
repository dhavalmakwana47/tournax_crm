<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Actions\Tournament\ImportMatchGroupTeamsAction;
use App\Exceptions\MatchException;
use App\Http\Requests\Tournament\AddMatchTeamRequest;
use App\Http\Requests\Tournament\ImportMatchGroupTeamsRequest;
use App\Http\Requests\Tournament\RemoveMatchTeamRequest;
use App\Http\Requests\Tournament\UpdateMatchSlotsRequest;
use App\Repositories\Contracts\MatchRepositoryInterface;
use App\Services\MatchService;
use Illuminate\Http\RedirectResponse;

class OrganizerMatchTeamController extends Controller
{
    public function __construct(
        private readonly MatchRepositoryInterface $matchRepository,
        private readonly MatchService $matchService,
        private readonly ImportMatchGroupTeamsAction $importAction,
    ) {}

    /**
     * Assign a single squad from the parent lobby group into a match slot.
     */
    public function addTeam(AddMatchTeamRequest $request): RedirectResponse
    {
        $matchId = (int) $request->validated('match_id');
        $teamId  = (int) $request->validated('team_id');
        $slot    = $request->filled('slot') ? (int) $request->validated('slot') : null;
        $lane    = $request->filled('lane') ? (string) $request->validated('lane') : null;

        $match = $this->matchRepository->findById($matchId);
        $match->loadMissing(['group.round.stage', 'scrimSession']);

        try {
            $this->matchService->addTeam($match, $teamId, $slot, $lane);
        } catch (MatchException $e) {
            return back()->with('error', $e->getMessage());
        }

        if ($match->isScrimMatch()) {
            return back()->with('success', 'Squad assigned to match!');
        }

        return redirect()
            ->route('organizer.tournaments.show', $match->group->round->stage->tournament_id)
            ->with('success', 'Squad assigned to match!');
    }

    /**
     * Remove a squad from a match lineup.
     */
    public function removeTeam(RemoveMatchTeamRequest $request): RedirectResponse
    {
        $matchId = (int) $request->validated('match_id');
        $teamId  = (int) $request->validated('team_id');

        $match = $this->matchRepository->findById($matchId);
        $match->loadMissing(['group.round.stage', 'scrimSession']);

        try {
            $this->matchService->removeTeam($match, $teamId);
        } catch (MatchException $e) {
            return back()->with('error', $e->getMessage());
        }

        if ($match->isScrimMatch()) {
            return back()->with('success', 'Squad removed from match.');
        }

        return redirect()
            ->route('organizer.tournaments.show', $match->group->round->stage->tournament_id)
            ->with('success', 'Squad removed from match.');
    }

    /**
     * Bulk update slot numbers, lanes, and statuses for a match lineup.
     */
    public function updateSlots(UpdateMatchSlotsRequest $request): RedirectResponse
    {
        $matchId = (int) $request->validated('match_id');
        $slots   = (array) $request->validated('slots');

        $match = $this->matchRepository->findById($matchId);
        $match->loadMissing(['group.round.stage', 'scrimSession']);

        $this->matchService->updateSlots($match, $slots);

        if ($match->isScrimMatch()) {
            $sessionId = (int) $match->scrim_session_id;
            if ($sessionId > 0) {
                foreach ($slots as $item) {
                    $teamId = (int) ($item['team_id'] ?? 0);
                    $slot = isset($item['slot']) ? (int) $item['slot'] : null;
                    if ($teamId <= 0 || $slot === null) {
                        continue;
                    }
                    \App\Models\ScrimBooking::query()
                        ->where('scrim_session_id', $sessionId)
                        ->where('team_id', $teamId)
                        ->where('status', \App\Enums\ScrimBookingStatus::Confirmed->value)
                        ->update(['slot' => $slot]);
                }
            }

            return back()->with('success', 'Match slots updated successfully!');
        }

        return redirect()
            ->route('organizer.tournaments.show', $match->group->round->stage->tournament_id)
            ->with('success', 'Match slots updated successfully!');
    }

    /**
     * Import all unassigned squads from the parent lobby group into a match.
     */
    public function importGroupTeams(ImportMatchGroupTeamsRequest $request): RedirectResponse
    {
        $matchId = (int) $request->validated('match_id');
        $shuffle = (bool) $request->boolean('shuffle');

        try {
            $result = $this->importAction->handle($matchId, $shuffle);
        } catch (MatchException $e) {
            return back()->with('error', $e->getMessage());
        }

        $message = $result['imported'] > 0
            ? "{$result['imported']} squad(s) imported from lobby with slots!"
            : 'All lobby squads are already in this match.';

        return redirect()
            ->route('organizer.tournaments.show', $result['tournament_id'])
            ->with('success', $message);
    }
}

