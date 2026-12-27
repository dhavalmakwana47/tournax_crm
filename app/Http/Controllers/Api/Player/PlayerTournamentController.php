<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\Player;

use App\Actions\Tournament\GetTournamentLeaderboardsAction;
use App\Enums\TournamentStatus;
use App\Enums\TournamentTeamStatus;
use App\Exceptions\TournamentPollException;
use App\Http\Controllers\Controller;
use App\Http\Requests\Player\JoinTournamentRequest;
use App\Http\Requests\Player\LeaveTournamentRequest;
use App\Http\Requests\Player\ListMyParticipatedTournamentsRequest;
use App\Http\Requests\Player\ListPlayerTournamentsRequest;
use App\Http\Requests\Player\ShowPlayerTournamentRequest;
use App\Http\Requests\Public\CastPollVoteRequest;
use App\Http\Resources\Tournament\PublicTournamentDetailResource;
use App\Http\Resources\Tournament\TournamentResource;
use App\Models\TournamentParticipationRequest;
use App\Models\TournamentTeam;
use App\Repositories\Contracts\GameRepositoryInterface;
use App\Repositories\Contracts\TournamentRepositoryInterface;
use App\Services\Player\PlayerTournamentService;
use App\Services\PublicTournamentService;
use App\Services\TournamentPollService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

class PlayerTournamentController extends Controller
{
    public function __construct(
        private readonly PlayerTournamentService $service,
        private readonly GameRepositoryInterface $gameRepository,
        private readonly TournamentRepositoryInterface $tournamentRepository,
        private readonly PublicTournamentService $publicTournamentService,
        private readonly GetTournamentLeaderboardsAction $leaderboardsAction,
        private readonly TournamentPollService $pollService,
    ) {}

    public function index(ListPlayerTournamentsRequest $request): AnonymousResourceCollection
    {
        $data = $request->validated();
        $userId = (int) $request->user()->id;
        $registrationOpen = array_key_exists('registration_open', $data) && $data['registration_open'] !== null
            ? (bool) $data['registration_open']
            : null;
        $participatedOnly = ! empty($data['participated_only']);

        $tournaments = $this->service->listPublic(
            (int) ($data['per_page'] ?? 15),
            $data['status'] ?? null,
            $data['search'] ?? null,
            isset($data['game_id']) ? (int) $data['game_id'] : null,
            $registrationOpen,
            $participatedOnly ? $userId : null,
        );

        $items = collect($tournaments->items());
        $tournamentIds = $items->pluck('id')->map(static fn ($id): int => (int) $id)->all();
        $participationMap = [];

        if ($tournamentIds !== []) {
            $requestsByTournament = TournamentParticipationRequest::query()
                ->where('user_id', $userId)
                ->whereIn('tournament_id', $tournamentIds)
                ->latest('id')
                ->get()
                ->groupBy('tournament_id');

            $teamsByTournament = TournamentTeam::query()
                ->whereIn('tournament_id', $tournamentIds)
                ->whereHas('team.players', static fn ($q) => $q->where('user_id', $userId))
                ->latest('id')
                ->get()
                ->groupBy('tournament_id');

            foreach ($items as $tournament) {
                $tid = (int) $tournament->id;
                $entry = $teamsByTournament->get($tid)?->first();
                $req = $requestsByTournament->get($tid)?->first();
                if ($entry === null && $req === null) {
                    continue;
                }

                $entryStatus = null;
                $canCheckIn = false;
                $isCheckedIn = false;
                if ($entry !== null) {
                    $entryStatus = $entry->status instanceof \BackedEnum
                        ? (string) $entry->status->value
                        : (string) $entry->status;
                    $checkInEnabled = (bool) ($tournament->settings?->check_in_enabled ?? false);
                    $isActive = in_array($tournament->status, [TournamentStatus::Published, TournamentStatus::Live], true);
                    $isCheckedIn = $entryStatus === TournamentTeamStatus::CheckedIn->value;
                    $canCheckIn = $checkInEnabled && $isActive && $entryStatus === TournamentTeamStatus::Approved->value;
                }

                $reqStatus = null;
                if ($req !== null) {
                    $reqStatus = $req->status instanceof \BackedEnum
                        ? (string) $req->status->value
                        : (string) $req->status;
                }

                $participationMap[(string) $tid] = [
                    'is_joined' => $entry !== null,
                    'team_id' => $entry ? (int) $entry->team_id : null,
                    'team_status' => $entryStatus,
                    'is_checked_in' => $isCheckedIn,
                    'can_check_in' => $canCheckIn,
                    'request_status' => $reqStatus,
                    'reference_code' => $req?->reference_code ?: ($req ? 'REQ-'.$req->id : null),
                ];
            }
        }

        $games = $this->gameRepository->allActive()
            ->map(static fn ($game): array => [
                'id' => (int) $game->id,
                'name' => (string) $game->name,
                'slug' => (string) ($game->slug ?? ''),
            ])
            ->values()
            ->all();

        return TournamentResource::collection($tournaments)->additional([
            'success' => true,
            'games' => $games,
            'my_participation' => (object) $participationMap,
        ]);
    }

    public function show(ShowPlayerTournamentRequest $request): JsonResponse
    {
        $tournament = $this->service->show((int) $request->validated('tournament_id'));

        return (new TournamentResource($tournament))
            ->additional(['success' => true])
            ->response();
    }

    public function fullDetail(Request $request): JsonResponse
    {
        $data = $request->validate([
            'tournament_id' => ['required_without:slug', 'nullable', 'integer', 'min:1'],
            'slug' => ['required_without:tournament_id', 'nullable', 'string', 'max:160'],
        ]);

        $allowedStatuses = $this->publicTournamentService->allowedStatuses();
        $tournament = ! empty($data['tournament_id'])
            ? $this->tournamentRepository->findPublicShowcaseById((int) $data['tournament_id'], $allowedStatuses)
            : $this->tournamentRepository->findPublicShowcaseBySlug(trim((string) $data['slug']), $allowedStatuses);

        $userId = (int) $request->user()->id;
        $voterKey = $this->pollService->resolveVoterKey($userId, null, $request->ip());

        $latestRequest = TournamentParticipationRequest::query()
            ->with('approvedTeam:id,name,short_name')
            ->where('tournament_id', $tournament->id)
            ->where('user_id', $userId)
            ->latest('id')
            ->first();

        $myRegistration = null;
        if ($latestRequest !== null) {
            $statusVal = $latestRequest->status instanceof \BackedEnum
                ? (string) $latestRequest->status->value
                : (string) $latestRequest->status;
            $myRegistration = [
                'id' => (int) $latestRequest->id,
                'reference_code' => $latestRequest->reference_code ?: ('REQ-'.$latestRequest->id),
                'team_name' => $latestRequest->team_name,
                'short_name' => $latestRequest->short_name,
                'player_count' => count((array) $latestRequest->players),
                'status' => $statusVal,
                'status_label' => match ($statusVal) {
                    'approved' => 'Accepted & Enrolled',
                    'rejected' => 'Rejected',
                    default => 'Pending Review',
                },
                'rejection_reason' => $latestRequest->rejection_reason,
                'submitted_at' => $latestRequest->created_at?->toISOString(),
                'reviewed_at' => $latestRequest->reviewed_at?->toISOString(),
                'approved_team_id' => $latestRequest->approved_team_id ? (int) $latestRequest->approved_team_id : null,
            ];
        }

        $myEntry = TournamentTeam::query()
            ->with('team:id,name,short_name')
            ->where('tournament_id', $tournament->id)
            ->whereHas('team.players', static fn ($q) => $q->where('user_id', $userId))
            ->latest('id')
            ->first();

        $myTeam = null;
        if ($myEntry !== null && $myEntry->team !== null) {
            $entryStatus = $myEntry->status instanceof \BackedEnum
                ? (string) $myEntry->status->value
                : (string) $myEntry->status;
            $checkInEnabled = (bool) ($tournament->settings?->check_in_enabled ?? false);
            $isActiveTournament = in_array($tournament->status, [TournamentStatus::Published, TournamentStatus::Live], true);
            $isCheckedIn = $entryStatus === TournamentTeamStatus::CheckedIn->value;
            $canCheckIn = $checkInEnabled && $isActiveTournament && $entryStatus === TournamentTeamStatus::Approved->value;

            $myTeam = [
                'team_id' => (int) $myEntry->team_id,
                'team_name' => $myEntry->team->name,
                'short_name' => $myEntry->team->short_name,
                'status' => $entryStatus,
                'seed' => $myEntry->seed,
                'registered_at' => $myEntry->registered_at?->toISOString(),
                'check_in_enabled' => $checkInEnabled,
                'is_checked_in' => $isCheckedIn,
                'can_check_in' => $canCheckIn,
                'can_leave' => $isActiveTournament && ! $isCheckedIn,
            ];
        }

        $tournament->loadMissing(['awards.team:id,name,short_name', 'awards.player:id,name']);
        $awards = $tournament->awards->map(static fn ($award): array => [
            'id' => (int) $award->id,
            'award_type' => $award->award_type instanceof \BackedEnum
                ? (string) $award->award_type->value
                : (string) $award->award_type,
            'value' => $award->value,
            'team_name' => $award->team?->name,
            'team_short_name' => $award->team?->short_name,
            'player_name' => $award->player?->name,
        ])->values()->all();

        return response()->json([
            'success' => true,
            'data' => [
                'tournament' => (new PublicTournamentDetailResource($tournament))->resolve($request),
                'leaderboards' => $this->leaderboardsAction->handle($tournament),
                'polls' => $this->pollService->listForPublic($tournament, $userId, $voterKey),
                'awards' => $awards,
                'my_registration' => $myRegistration,
                'my_team' => $myTeam,
            ],
        ]);
    }

    public function votePoll(CastPollVoteRequest $request): JsonResponse
    {
        $meta = $request->validate([
            'tournament_id' => ['required_without:slug', 'nullable', 'integer', 'min:1'],
            'slug' => ['required_without:tournament_id', 'nullable', 'string', 'max:160'],
            'poll_id' => ['required', 'integer', 'min:1'],
        ]);

        $allowedStatuses = $this->publicTournamentService->allowedStatuses();
        $tournament = ! empty($meta['tournament_id'])
            ? $this->tournamentRepository->findPublicShowcaseById((int) $meta['tournament_id'], $allowedStatuses)
            : $this->tournamentRepository->findPublicShowcaseBySlug(trim((string) $meta['slug']), $allowedStatuses);

        $voterKey = $this->pollService->resolveVoterKey(
            $request->user()?->id,
            null,
            $request->ip(),
        );

        try {
            $updatedPoll = $this->pollService->castVote(
                $tournament,
                (int) $meta['poll_id'],
                $request->toDTO($voterKey),
            );

            return response()->json([
                'success' => true,
                'message' => 'Your vote has been recorded!',
                'data' => $updatedPoll,
            ]);
        } catch (TournamentPollException $e) {
            $statusCode = match (true) {
                str_contains(strtolower($e->getMessage()), 'sign in') => 401,
                str_contains(strtolower($e->getMessage()), 'registered') => 403,
                default => 422,
            };

            return response()->json([
                'success' => false,
                'message' => $e->getMessage(),
            ], $statusCode);
        }
    }

    public function join(JoinTournamentRequest $request): JsonResponse
    {
        $data = $request->validated();
        $tournamentTeam = $this->service->join(
            $request->user()->id,
            (int) $data['tournament_id'],
            (int) $data['team_id'],
        );

        return response()->json([
            'success' => true,
            'message' => 'Team registered successfully. Awaiting approval.',
            'data' => [
                'tournament_id' => $tournamentTeam->tournament_id,
                'team_id' => $tournamentTeam->team_id,
                'status' => $tournamentTeam->status->value,
                'registered_at' => $tournamentTeam->registered_at?->toISOString(),
            ],
        ], 201);
    }

    public function leave(LeaveTournamentRequest $request): JsonResponse
    {
        $data = $request->validated();
        $this->service->leave(
            $request->user()->id,
            (int) $data['tournament_id'],
            (int) $data['team_id'],
        );

        return response()->json([
            'success' => true,
            'message' => 'Team has left the tournament.',
        ]);
    }

    public function participated(ListMyParticipatedTournamentsRequest $request): AnonymousResourceCollection
    {
        $data = $request->validated();
        $tournaments = $this->service->listParticipated(
            $request->user()->id,
            (int) ($data['per_page'] ?? 15),
            $data['status'] ?? null,
        );

        return TournamentResource::collection($tournaments)->additional([
            'success' => true,
        ]);
    }
}
