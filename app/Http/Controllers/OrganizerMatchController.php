<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Actions\Tournament\CreateMatchAction;
use App\Actions\Tournament\GenerateMatchesAction;
use App\DTOs\CreateMatchDTO;
use App\DTOs\GenerateMatchesDTO;
use App\Exceptions\PlanQuotaException;
use App\Http\Requests\Tournament\CreateMatchRequest;
use App\Http\Requests\Tournament\DeleteMatchRequest;
use App\Http\Requests\Tournament\GenerateMatchesRequest;
use App\Http\Requests\Tournament\UpdateMatchRequest;
use App\Http\Requests\Tournament\UpdateMatchRoomRequest;
use App\Repositories\Contracts\GroupRepositoryInterface;
use App\Repositories\Contracts\MatchRepositoryInterface;
use App\Services\LeaderboardService;
use App\Services\Player\PlayerNotificationService;
use Illuminate\Http\RedirectResponse;

class OrganizerMatchController extends Controller
{
    public function __construct(
        private readonly CreateMatchAction $createAction,
        private readonly GenerateMatchesAction $generateAction,
        private readonly MatchRepositoryInterface $matchRepository,
        private readonly GroupRepositoryInterface $groupRepository,
        private readonly PlayerNotificationService $notificationService,
        private readonly LeaderboardService $leaderboardService,
    ) {}

    /**
     * Store a newly created match in storage.
     */
    public function store(CreateMatchRequest $request): RedirectResponse
    {
        $data = $request->validated();
        $group = $this->groupRepository->findById((int) $data['group_id']);
        $group->loadMissing('round.stage.tournament');

        $dto = CreateMatchDTO::fromArray($data, $group->id);
        $match = $this->createAction->handle($dto, $group);

        return redirect()
            ->route('organizer.tournaments.show', $group->round->stage->tournament_id)
            ->with('success', "Match '{$match->name}' scheduled successfully!");
    }

    /**
     * Update the specified match in storage.
     */
    public function update(UpdateMatchRequest $request): RedirectResponse
    {
        $data = $request->validated();
        $match = $this->matchRepository->findById((int) $data['match_id']);
        $match->loadMissing(['group.round.stage.tournament', 'scrimSession.series']);

        unset($data['match_id']);

        $wasRoomPublished = $match->hasPublishedRoom();

        if (array_key_exists('publish_room', $data)) {
            $publishRoom = (bool) $data['publish_room'];
            $roomId = array_key_exists('room_id', $data) ? $data['room_id'] : $match->room_id;
            $data['room_published_at'] = ($publishRoom && ! empty($roomId))
                ? ($match->room_published_at ?? now())
                : null;
            unset($data['publish_room']);
        }

        $updated = $this->matchRepository->update($match, $data);

        if (! $wasRoomPublished && $updated->hasPublishedRoom() && $updated->isTournamentMatch()) {
            $this->notificationService->notifyRoomPublished($updated);
        }

        if ($updated->isScrimMatch()) {
            return back()->with('success', "Match '{$updated->name}' updated successfully!");
        }

        return redirect()
            ->route('organizer.tournaments.show', $match->group->round->stage->tournament_id)
            ->with('success', "Match '{$updated->name}' updated successfully!");
    }

    public function updateRoom(UpdateMatchRoomRequest $request): RedirectResponse
    {
        $data = $request->validated();
        $match = $this->matchRepository->findById((int) $data['match_id']);
        $match->loadMissing('group.round.stage.tournament');

        $wasRoomPublished = $match->hasPublishedRoom();
        $roomId = array_key_exists('room_id', $data) ? $data['room_id'] : $match->room_id;
        $roomPassword = array_key_exists('room_password', $data) ? $data['room_password'] : $match->room_password;
        $publishRoom = (bool) $data['publish_room'];

        if ($publishRoom && empty($roomId)) {
            return back()->with('error', 'Enter a Room ID before publishing lobby credentials to players.');
        }

        $updated = $this->matchRepository->update($match, [
            'room_id'           => $roomId,
            'room_password'     => $roomPassword,
            'room_published_at' => $publishRoom ? ($match->room_published_at ?? now()) : null,
        ]);

        if (! $wasRoomPublished && $updated->hasPublishedRoom()) {
            $this->notificationService->notifyRoomPublished($updated);
        }

        return back()->with(
            'success',
            $publishRoom
                ? 'Room ID & password published to eligible slotted squads.'
                : 'Room credentials updated and hidden from players.',
        );
    }

    /**
     * Remove the specified match from storage.
     */
    public function destroy(DeleteMatchRequest $request): RedirectResponse
    {
        $match = $this->matchRepository->findById((int) $request->validated('match_id'));
        $match->loadMissing(['group.round.stage.tournament', 'scrimSession.series']);

        if ($match->isScrimMatch()) {
            $this->matchRepository->delete($match);

            return back()->with('success', 'Match removed successfully.');
        }

        $groupId      = (int) $match->group_id;
        $roundId      = (int) $match->group->round_id;
        $stageId      = (int) $match->group->round->stage_id;
        $tournamentId = (int) $match->group->round->stage->tournament_id;

        $this->matchRepository->delete($match);

        $this->leaderboardService->recalculate($groupId, $roundId, $stageId, $tournamentId);

        return redirect()
            ->route('organizer.tournaments.show', $tournamentId)
            ->with('success', 'Match removed successfully.');
    }

    /**
     * Bulk-schedule sequential matches for a lobby group or entire round.
     */
    public function generate(GenerateMatchesRequest $request): RedirectResponse
    {
        $dto = GenerateMatchesDTO::fromArray($request->validated());

        try {
            $result = $this->generateAction->handle($dto);
        } catch (PlanQuotaException $e) {
            return back()->with('error', $e->getMessage())->with('upgrade_required', true);
        }

        return redirect()
            ->route('organizer.tournaments.show', $result['tournament_id'])
            ->with('success', "{$result['created']} match(es) scheduled successfully!");
    }
}
