<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\Organizer;

use App\Enums\ParticipationRequestStatusEnum;
use App\Http\Controllers\Controller;
use App\Http\Requests\Tournament\ApiListOrganizerParticipationRequestsRequest;
use App\Http\Requests\Tournament\ApiReviewParticipationRequest;
use App\Http\Resources\Tournament\TournamentParticipationRequestResource;
use App\Http\Resources\Tournament\TournamentResource;
use App\Repositories\Contracts\TournamentParticipationRepositoryInterface;
use App\Services\TournamentRegistrationService;
use Illuminate\Http\JsonResponse;

class OrganizerParticipationRequestController extends Controller
{
    public function __construct(
        private readonly TournamentParticipationRepositoryInterface $participationRepository,
        private readonly TournamentRegistrationService $registrationService,
    ) {}

    public function index(ApiListOrganizerParticipationRequestsRequest $request): JsonResponse
    {
        $organizerId = (int) $request->user()->id;
        $tournamentId = isset($request->validated()['tournament_id'])
            ? (int) $request->validated('tournament_id')
            : null;
        $status = strtolower((string) ($request->validated('status') ?? 'pending'));
        if (! in_array($status, ['pending', 'approved', 'rejected', 'all'], true)) {
            $status = 'pending';
        }

        $tournaments = $this->registrationService->listOrganizerTournamentsForRegistration($organizerId);
        $requests = $this->registrationService->listOrganizerParticipationRequests($organizerId, $tournamentId);

        $counts = [
            'all' => $requests->count(),
            'pending' => 0,
            'approved' => 0,
            'rejected' => 0,
        ];

        foreach ($requests as $item) {
            $value = $item->status instanceof ParticipationRequestStatusEnum
                ? $item->status->value
                : (string) $item->status;

            if (isset($counts[$value])) {
                $counts[$value]++;
            }
        }

        $filtered = $status === 'all'
            ? $requests
            : $requests->filter(function ($item) use ($status): bool {
                $value = $item->status instanceof ParticipationRequestStatusEnum
                    ? $item->status->value
                    : (string) $item->status;

                return $value === $status;
            })->values();

        return response()->json([
            'success' => true,
            'data' => [
                'filters' => [
                    'tournament_id' => $tournamentId,
                    'status' => $status,
                ],
                'counts' => $counts,
                'tournaments' => TournamentResource::collection($tournaments)->resolve(),
                'requests' => TournamentParticipationRequestResource::collection($filtered)->resolve(),
            ],
        ]);
    }

    public function approve(ApiReviewParticipationRequest $request): JsonResponse
    {
        $participationRequest = $this->participationRepository->findByIdOrFail(
            (int) $request->validated('request_id'),
        );

        $team = $this->registrationService->approveRequest($participationRequest, $request->user());
        $team->loadMissing('players');

        $fresh = $this->participationRepository->findByIdOrFail((int) $participationRequest->id);
        $fresh->loadMissing(['tournament.game', 'approvedTeam', 'user', 'reviewer']);

        return response()->json([
            'success' => true,
            'message' => "Accepted '{$team->name}' and added team + ".$team->players->count().' player(s) to the tournament!',
            'data' => [
                'request' => (new TournamentParticipationRequestResource($fresh))->resolve(),
                'team' => [
                    'id' => $team->id,
                    'name' => $team->name,
                    'short_name' => $team->short_name,
                    'player_count' => $team->players->count(),
                ],
            ],
        ]);
    }

    public function reject(ApiReviewParticipationRequest $request): JsonResponse
    {
        $participationRequest = $this->participationRepository->findByIdOrFail(
            (int) $request->validated('request_id'),
        );

        $updated = $this->registrationService->rejectRequest(
            $participationRequest,
            $request->user(),
            $request->validated('rejection_reason'),
        );
        $updated->loadMissing(['tournament.game', 'approvedTeam', 'user', 'reviewer']);

        return response()->json([
            'success' => true,
            'message' => "Participation request for '{$updated->team_name}' rejected.",
            'data' => (new TournamentParticipationRequestResource($updated))->resolve(),
        ]);
    }
}
