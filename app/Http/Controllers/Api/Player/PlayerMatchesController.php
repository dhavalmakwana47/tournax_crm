<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\Player;

use App\DTOs\Player\SubmitMatchProofDTO;
use App\DTOs\Player\TournamentCheckInDTO;
use App\Exceptions\MatchSubmissionException;
use App\Exceptions\PlayerCheckInException;
use App\Http\Controllers\Controller;
use App\Http\Requests\Player\ApiListPlayerMatchesRequest;
use App\Http\Requests\Player\ApiShowPlayerMatchRequest;
use App\Http\Requests\Player\ApiTournamentCheckInRequest;
use App\Http\Requests\Player\SubmitMatchProofRequest;
use App\Http\Resources\Tournament\MatchResultSubmissionResource;
use App\Services\Player\PlayerCheckInService;
use App\Services\Player\PlayerMatchesService;
use App\Services\Tournament\MatchResultSubmissionService;
use Illuminate\Http\JsonResponse;

class PlayerMatchesController extends Controller
{
    public function __construct(
        private readonly PlayerMatchesService $matchesService,
        private readonly MatchResultSubmissionService $submissionService,
        private readonly PlayerCheckInService $checkInService,
    ) {}

    public function index(ApiListPlayerMatchesRequest $request): JsonResponse
    {
        $status = strtolower((string) ($request->validated('status') ?? 'all'));
        $type = strtolower((string) ($request->validated('type') ?? 'all'));
        $action = strtolower((string) ($request->validated('action') ?? 'all'));
        $gameId = (int) ($request->validated('game_id') ?? 0);
        $tournamentId = (int) ($request->validated('tournament_id') ?? 0);
        $search = trim((string) ($request->validated('q') ?? ''));
        $page = max(1, (int) ($request->validated('page') ?? 1));
        $focusedMatchId = (int) ($request->validated('match_id') ?? 0);

        $payload = $this->matchesService->buildMatchesPage(
            (int) $request->user()->id,
            $status !== '' ? $status : 'all',
            $search,
            $page,
            20,
            $focusedMatchId > 0 ? $focusedMatchId : null,
            $type !== '' ? $type : 'all',
            $gameId > 0 ? $gameId : null,
            $action !== '' ? $action : 'all',
            $tournamentId > 0 ? $tournamentId : null,
        );

        $matches = $payload['matches'] ?? $payload['allMatches'] ?? [];

        $focusedMatch = null;
        if ($focusedMatchId > 0) {
            $focusedMatch = collect($matches)
                ->first(static fn (array $row): bool => (int) ($row['id'] ?? 0) === $focusedMatchId);
        }

        return response()->json([
            'success' => true,
            'data' => [
                'summary' => $this->summaryToApi($payload['summary'] ?? []),
                'filter' => $status === '' ? 'all' : $status,
                'filters' => [
                    'status' => $status === '' ? 'all' : $status,
                    'type' => $type === '' ? 'all' : $type,
                    'action' => $action === '' ? 'all' : $action,
                    'game_id' => $gameId > 0 ? $gameId : null,
                    'tournament_id' => $tournamentId > 0 ? $tournamentId : null,
                    'q' => $search !== '' ? $search : null,
                ],
                'filter_options' => $payload['filterOptions'] ?? null,
                'pagination' => $payload['pagination'] ?? null,
                'focused_match_id' => $focusedMatchId > 0 ? $focusedMatchId : null,
                'focused_match' => $focusedMatch ? $this->matchToApi($focusedMatch) : null,
                'matches' => array_map(fn (array $row): array => $this->matchToApi($row), $matches),
                'live_matches' => array_map(fn (array $row): array => $this->matchToApi($row), $payload['liveMatches'] ?? []),
                'upcoming_matches' => array_map(fn (array $row): array => $this->matchToApi($row), $payload['upcomingMatches'] ?? []),
                'completed_matches' => array_map(fn (array $row): array => $this->matchToApi($row), $payload['completedMatches'] ?? []),
            ],
        ]);
    }

    public function show(ApiShowPlayerMatchRequest $request): JsonResponse
    {
        $matchId = (int) $request->validated('match_id');
        $payload = $this->matchesService->buildMatchesPage(
            (int) $request->user()->id,
            'all',
            '',
            1,
            1,
            $matchId,
        );

        $match = collect($payload['matches'] ?? $payload['allMatches'] ?? [])
            ->first(static fn (array $row): bool => (int) ($row['id'] ?? 0) === $matchId);

        if ($match === null) {
            return response()->json([
                'success' => false,
                'message' => 'Match not found in your Match Center.',
            ], 404);
        }

        return response()->json([
            'success' => true,
            'data' => $this->matchToApi($match),
        ]);
    }

    public function submitProof(SubmitMatchProofRequest $request): JsonResponse
    {
        $dto = SubmitMatchProofDTO::fromRequest(
            $request->validated(),
            array_values($request->file('images', [])),
        );

        try {
            $submission = $this->submissionService->submitProof((int) $request->user()->id, $dto);
        } catch (MatchSubmissionException $exception) {
            return response()->json([
                'success' => false,
                'message' => $exception->getMessage(),
            ], $exception->getStatusCode());
        }

        $message = $dto->type->value === 'dispute'
            ? 'Score dispute & screenshots submitted to the organizer.'
            : 'Match proof screenshots uploaded successfully.';

        return (new MatchResultSubmissionResource($submission))
            ->additional([
                'success' => true,
                'message' => $message,
            ])
            ->response()
            ->setStatusCode(201);
    }

    public function checkIn(ApiTournamentCheckInRequest $request): JsonResponse
    {
        $dto = TournamentCheckInDTO::fromArray($request->validated());

        try {
            $entry = $this->checkInService->checkIn((int) $request->user()->id, $dto);
        } catch (PlayerCheckInException $exception) {
            return response()->json([
                'success' => false,
                'message' => $exception->getMessage(),
            ], 422);
        }

        $entry->loadMissing('team');
        $teamName = $entry->team?->name ?? 'Your squad';

        return response()->json([
            'success' => true,
            'message' => "{$teamName} is checked in! Match Room credentials will unlock once published.",
            'data' => [
                'tournament_id' => (int) $entry->tournament_id,
                'team_id' => (int) $entry->team_id,
                'status' => $entry->status instanceof \BackedEnum
                    ? (string) $entry->status->value
                    : (string) $entry->status,
                'team' => $entry->team ? [
                    'id' => $entry->team->id,
                    'name' => $entry->team->name,
                    'short_name' => $entry->team->short_name,
                ] : null,
            ],
        ]);
    }

    /**
     * @param  array<string, mixed>  $summary
     * @return array<string, int>
     */
    private function summaryToApi(array $summary): array
    {
        return [
            'live_count' => (int) ($summary['liveCount'] ?? 0),
            'upcoming_count' => (int) ($summary['upcomingCount'] ?? 0),
            'completed_count' => (int) ($summary['completedCount'] ?? 0),
            'total_count' => (int) ($summary['totalCount'] ?? 0),
        ];
    }

    /**
     * @param  array<string, mixed>  $match
     * @return array<string, mixed>
     */
    private function matchToApi(array $match): array
    {
        $team = $match['team'] ?? null;
        $tournament = $match['tournament'] ?? null;
        $room = $match['roomAccess'] ?? [];
        $standing = $match['groupStanding'] ?? null;
        $scorecard = $match['scorecard'] ?? null;
        $proof = $match['proofSubmission'] ?? [];

        return [
            'id' => $match['id'] ?? null,
            'name' => $match['name'] ?? null,
            'match_number' => $match['matchNumber'] ?? null,
            'map' => $match['map'] ?? null,
            'status' => $match['status'] ?? null,
            'is_live' => (bool) ($match['isLive'] ?? false),
            'is_completed' => (bool) ($match['isCompleted'] ?? false),
            'scheduled_at' => $match['scheduledAt'] ?? null,
            'scheduled_label' => $match['scheduledLabel'] ?? null,
            'relative_time' => $match['relativeTime'] ?? null,
            'teams_count' => (int) ($match['teamsCount'] ?? 0),
            'hierarchy' => [
                'stage' => $match['hierarchy']['stage'] ?? null,
                'round' => $match['hierarchy']['round'] ?? null,
                'group' => $match['hierarchy']['group'] ?? null,
            ],
            'team' => is_array($team) ? [
                'id' => $team['id'] ?? null,
                'name' => $team['name'] ?? null,
                'short_name' => $team['shortName'] ?? null,
                'slot' => $team['slot'] ?? null,
                'lane' => $team['lane'] ?? null,
            ] : null,
            'tournament' => is_array($tournament) ? [
                'id' => $tournament['id'] ?? null,
                'name' => $tournament['name'] ?? null,
                'slug' => $tournament['slug'] ?? null,
                'game' => $tournament['game'] ?? null,
                'mode' => $tournament['mode'] ?? null,
                'url' => $tournament['url'] ?? null,
            ] : null,
            'room_access' => [
                'check_in_required' => (bool) ($room['checkInRequired'] ?? false),
                'entry_status' => $room['entryStatus'] ?? null,
                'is_checked_in' => (bool) ($room['isCheckedIn'] ?? false),
                'can_check_in' => (bool) ($room['canCheckIn'] ?? false),
                'room_published' => (bool) ($room['roomPublished'] ?? false),
                'can_view_room' => (bool) ($room['canViewRoom'] ?? false),
                'room_id' => $room['roomId'] ?? null,
                'room_password' => $room['roomPassword'] ?? null,
                'room_published_at' => $room['roomPublishedAt'] ?? null,
            ],
            'group_standing' => is_array($standing) ? [
                'rank' => (int) ($standing['rank'] ?? 0),
                'points' => (int) ($standing['points'] ?? 0),
                'kills' => (int) ($standing['kills'] ?? 0),
                'wins' => (int) ($standing['wins'] ?? 0),
                'matches' => (int) ($standing['matches'] ?? 0),
            ] : null,
            'scorecard' => is_array($scorecard) ? [
                'has_summary' => (bool) ($scorecard['hasSummary'] ?? false),
                'placement' => $scorecard['placement'] ?? null,
                'kills' => (int) ($scorecard['kills'] ?? 0),
                'placement_points' => (int) ($scorecard['placementPoints'] ?? 0),
                'kill_points' => (int) ($scorecard['killPoints'] ?? 0),
                'bonus_points' => (int) ($scorecard['bonusPoints'] ?? 0),
                'penalty_points' => (int) ($scorecard['penaltyPoints'] ?? 0),
                'total_points' => (int) ($scorecard['totalPoints'] ?? 0),
                'players' => array_map(static fn (array $player): array => [
                    'id' => $player['id'] ?? null,
                    'name' => $player['name'] ?? null,
                    'game_uid' => $player['gameUid'] ?? null,
                    'role' => $player['role'] ?? null,
                    'is_current_user' => (bool) ($player['isCurrentUser'] ?? false),
                    'kills' => (int) ($player['kills'] ?? 0),
                    'assists' => (int) ($player['assists'] ?? 0),
                    'damage' => (int) ($player['damage'] ?? 0),
                    'headshots' => (int) ($player['headshots'] ?? 0),
                    'revives' => (int) ($player['revives'] ?? 0),
                ], $scorecard['players'] ?? []),
            ] : null,
            'proof_submission' => [
                'can_submit' => (bool) ($proof['canSubmit'] ?? false),
                'lock_reason' => $proof['lockReason'] ?? null,
                'has_pending_dispute' => (bool) ($proof['hasPendingDispute'] ?? false),
                'max_images' => (int) ($proof['maxImages'] ?? 4),
                'max_image_kb' => (int) ($proof['maxImageKb'] ?? 500),
                'submissions' => array_map(static fn (array $row): array => [
                    'id' => $row['id'] ?? null,
                    'type' => $row['type'] ?? null,
                    'status' => $row['status'] ?? null,
                    'claimed_rank' => $row['claimedRank'] ?? null,
                    'claimed_kills' => $row['claimedKills'] ?? null,
                    'reason' => $row['reason'] ?? null,
                    'organizer_note' => $row['organizerNote'] ?? null,
                    'submitter_name' => $row['submitterName'] ?? null,
                    'reviewer_name' => $row['reviewerName'] ?? null,
                    'created_at' => $row['createdAt'] ?? null,
                    'reviewed_at' => $row['reviewedAt'] ?? null,
                    'images' => array_map(static fn (array $image): array => [
                        'index' => $image['index'] ?? null,
                        'url' => $image['url'] ?? null,
                    ], $row['images'] ?? []),
                ], $proof['submissions'] ?? []),
            ],
        ];
    }
}
