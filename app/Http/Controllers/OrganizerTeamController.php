<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Actions\Tournament\AddPlayerAction;
use App\Actions\Tournament\CreateTeamAction;
use App\DTOs\CreatePlayerDTO;
use App\DTOs\CreateTeamDTO;
use App\Exceptions\TeamException;
use App\Http\Requests\Tournament\AddGroupTeamRequest;
use App\Http\Requests\Tournament\DeleteWebPlayerRequest;
use App\Http\Requests\Tournament\DeleteWebTeamRequest;
use App\Http\Requests\Tournament\RemoveGroupTeamRequest;
use App\Http\Requests\Tournament\StoreWebPlayerRequest;
use App\Http\Requests\Tournament\StoreWebTeamRequest;
use App\Http\Requests\Tournament\UpdateWebPlayerRequest;
use App\Http\Requests\Tournament\UpdateWebTeamRequest;
use App\Exceptions\GroupException;
use App\Repositories\Contracts\GroupRepositoryInterface;
use App\Repositories\Contracts\TeamRepositoryInterface;
use App\Repositories\Contracts\TournamentRepositoryInterface;
use App\Services\GroupService;
use App\Services\TeamService;
use Illuminate\Http\RedirectResponse;

class OrganizerTeamController extends Controller
{
    public function __construct(
        private readonly CreateTeamAction $createTeamAction,
        private readonly AddPlayerAction $addPlayerAction,
        private readonly TeamRepositoryInterface $teamRepository,
        private readonly TournamentRepositoryInterface $tournamentRepository,
        private readonly GroupRepositoryInterface $groupRepository,
        private readonly GroupService $groupService,
        private readonly TeamService $teamService,
    ) {}

    /**
     * Register a new squad/team to a tournament.
     */
    public function storeTeam(StoreWebTeamRequest $request): RedirectResponse
    {
        $data = $request->validated();
        $tournament = $this->tournamentRepository->findById((int) $data['tournament_id']);

        try {
            $dto  = CreateTeamDTO::fromArray($data, (int) $request->user()->id);
            $team = $this->createTeamAction->handle($dto, $tournament);
        } catch (TeamException $e) {
            return back()->withErrors(['name' => $e->getMessage()])->withInput();
        }

        return redirect()
            ->route('organizer.tournaments.show', $tournament->id)
            ->with('success', "Team '{$team->name}' registered successfully!");
    }

    /**
     * Update an existing squad's details.
     */
    public function updateTeam(UpdateWebTeamRequest $request): RedirectResponse
    {
        $data = $request->validated();
        $team = $this->teamRepository->findWithPlayers((int) $data['team_id']);
        $team->loadMissing('tournamentTeams.tournament');

        $tournament = $team->tournamentTeams->first()?->tournament;
        $updated = $this->teamService->updateTeam($data, $team, $tournament);

        return redirect()
            ->route('organizer.tournaments.show', $tournament->id)
            ->with('success', "Team '{$updated->name}' updated successfully!");
    }

    /**
     * Remove a team and its players from a tournament.
     */
    public function destroyTeam(DeleteWebTeamRequest $request): RedirectResponse
    {
        $data = $request->validated();
        $team = $this->teamRepository->findWithPlayers((int) $data['team_id']);
        $tournament = $this->tournamentRepository->findById((int) $data['tournament_id']);

        $this->teamService->deleteTeam($team, $tournament);

        return redirect()
            ->route('organizer.tournaments.show', $tournament->id)
            ->with('success', 'Team removed from tournament.');
    }

    /**
     * Add a player to a team squad roster.
     */
    public function storePlayer(StoreWebPlayerRequest $request): RedirectResponse
    {
        $data = $request->validated();
        $tournament = $this->tournamentRepository->findById((int) $data['tournament_id']);

        try {
            $dto    = CreatePlayerDTO::fromArray($data, (int) $data['team_id'], (int) $request->user()->id);
            $player = $this->addPlayerAction->handle($dto, $tournament);
        } catch (TeamException $e) {
            return back()->withErrors(['game_uid' => $e->getMessage()])->withInput();
        }

        return redirect()
            ->route('organizer.tournaments.show', $tournament->id)
            ->with('success', "Player '{$player->name}' added to squad!");
    }

    /**
     * Update a player's profile details.
     */
    public function updatePlayer(UpdateWebPlayerRequest $request): RedirectResponse
    {
        $data = $request->validated();
        $player = $this->teamRepository->findPlayer((int) $data['player_id']);
        $player->loadMissing('team.tournamentTeams.tournament');

        $tournament = $player->team->tournamentTeams->first()?->tournament;
        $updated = $this->teamService->updatePlayer($data, $player, $tournament);

        return redirect()
            ->route('organizer.tournaments.show', $tournament->id)
            ->with('success', "Player '{$updated->name}' updated successfully!");
    }

    /**
     * Remove a player from a squad roster.
     */
    public function destroyPlayer(DeleteWebPlayerRequest $request): RedirectResponse
    {
        $data = $request->validated();
        $player = $this->teamRepository->findPlayer((int) $data['player_id']);
        $tournament = $this->tournamentRepository->findById((int) $data['tournament_id']);

        $this->teamService->deletePlayer($player, $tournament);

        return redirect()
            ->route('organizer.tournaments.show', $tournament->id)
            ->with('success', 'Player removed from squad.');
    }

    /**
     * Assign a participating team to a lobby group.
     */
    public function assignToGroup(AddGroupTeamRequest $request): RedirectResponse
    {
        $groupId = (int) $request->validated('group_id');
        $teamId = (int) $request->validated('team_id');
        $seed = $request->filled('seed') ? (int) $request->validated('seed') : null;

        $group = $this->groupRepository->findById($groupId);
        $group->loadMissing('round.stage.tournament');

        try {
            $this->groupService->addTeam($group, $teamId, $seed);
        } catch (GroupException $e) {
            return back()->with('error', $e->getMessage());
        }

        return redirect()
            ->route('organizer.tournaments.show', $group->round->stage->tournament_id)
            ->with('success', "Team assigned to {$group->name}!");
    }

    /**
     * Remove a team from a lobby group.
     */
    public function removeFromGroup(RemoveGroupTeamRequest $request): RedirectResponse
    {
        $groupId = (int) $request->validated('group_id');
        $teamId = (int) $request->validated('team_id');

        $group = $this->groupRepository->findById($groupId);
        $group->loadMissing('round.stage.tournament');

        try {
            $this->groupService->removeTeam($group, $teamId);
        } catch (GroupException $e) {
            return back()->with('error', $e->getMessage());
        }

        return redirect()
            ->route('organizer.tournaments.show', $group->round->stage->tournament_id)
            ->with('success', "Team removed from {$group->name}.");
    }
}
