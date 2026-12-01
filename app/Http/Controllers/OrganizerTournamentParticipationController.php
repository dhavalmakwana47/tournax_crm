<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Http\Requests\Tournament\ReviewParticipationRequest;
use App\Http\Requests\Tournament\ToggleTournamentRegistrationRequest;
use App\Http\Resources\Tournament\TournamentParticipationRequestResource;
use App\Http\Resources\Tournament\TournamentResource;
use App\Repositories\Contracts\TournamentParticipationRepositoryInterface;
use App\Repositories\Contracts\TournamentRepositoryInterface;
use App\Services\TournamentRegistrationService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response as InertiaResponse;

class OrganizerTournamentParticipationController extends Controller
{
    public function __construct(
        private readonly TournamentRepositoryInterface $tournamentRepository,
        private readonly TournamentParticipationRepositoryInterface $participationRepository,
        private readonly TournamentRegistrationService $registrationService,
    ) {}

    public function index(Request $request): InertiaResponse
    {
        $organizerId = (int) $request->user()->id;
        $tournamentId = $request->query('tournament_id') ? (int) $request->query('tournament_id') : null;
        $status = (string) $request->query('status', 'pending');

        $tournaments = $this->registrationService->listOrganizerTournamentsForRegistration($organizerId);
        $requests = $this->registrationService->listOrganizerParticipationRequests($organizerId, $tournamentId);

        return Inertia::render('Organizer/ParticipationRequests/Index', [
            'requests'    => TournamentParticipationRequestResource::collection($requests),
            'tournaments' => TournamentResource::collection($tournaments),
            'filters'     => [
                'tournament_id' => $tournamentId ? (string) $tournamentId : '',
                'status'        => in_array($status, ['pending', 'approved', 'rejected', 'all'], true) ? $status : 'pending',
            ],
        ]);
    }

    public function toggle(ToggleTournamentRegistrationRequest $request, int $tournament): RedirectResponse
    {
        $item = $this->tournamentRepository->findById($tournament);
        abort_if((int) $item->created_by !== (int) $request->user()->id, 403, 'Unauthorized access to this tournament.');

        $enabled = (bool) $request->validated('enabled');
        $this->registrationService->toggleRegistration($item, $enabled);

        return back()->with(
            'success',
            $enabled
                ? 'Open participation link is now active for teams!'
                : 'Open participation link has been deactivated.',
        );
    }

    public function approve(ReviewParticipationRequest $request): RedirectResponse
    {
        $participationRequest = $this->participationRepository->findByIdOrFail(
            (int) $request->validated('request_id'),
        );

        $team = $this->registrationService->approveRequest($participationRequest, $request->user());

        return back()->with(
            'success',
            "Accepted '{$team->name}' and added team + " . $team->players->count() . ' player(s) to the tournament!',
        );
    }

    public function reject(ReviewParticipationRequest $request): RedirectResponse
    {
        $participationRequest = $this->participationRepository->findByIdOrFail(
            (int) $request->validated('request_id'),
        );

        $updated = $this->registrationService->rejectRequest(
            $participationRequest,
            $request->user(),
            $request->validated('rejection_reason'),
        );

        return back()->with('success', "Participation request for '{$updated->team_name}' rejected.");
    }
}

