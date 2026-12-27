<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\Player;

use App\DTOs\Tournament\SubmitParticipationRequestDTO;
use App\Http\Controllers\Controller;
use App\Http\Requests\Player\ListPlayerParticipationRequestsRequest;
use App\Http\Requests\Player\LookupPlayerParticipationRequest;
use App\Http\Requests\Player\ShowPlayerParticipationFormRequest;
use App\Http\Requests\Player\SubmitPlayerParticipationRequest;
use App\Http\Resources\Player\PlayerParticipationRequestResource;
use App\Services\Player\PlayerParticipationRequestService;
use App\Services\Player\PlayerSquadService;
use App\Services\Player\PlayerStatsService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class PlayerParticipationRequestController extends Controller
{
    public function __construct(
        private readonly PlayerParticipationRequestService $service,
        private readonly PlayerSquadService $squadService,
        private readonly PlayerStatsService $statsService,
    ) {}

    public function index(ListPlayerParticipationRequestsRequest $request): JsonResponse
    {
        $status = (string) ($request->validated('status') ?? 'pending');
        $search = trim((string) ($request->validated('search') ?? ''));
        $page = max(1, (int) ($request->validated('page') ?? 1));
        $tracker = $this->service->buildTracker(
            (int) $request->user()->id,
            $status !== '' ? $status : 'pending',
            $search,
            $page,
            20,
        );

        $requests = collect($tracker['requests']);

        return response()->json([
            'success' => true,
            'data' => [
                'counts' => $tracker['counts'],
                'pagination' => $tracker['pagination'],
                'requests' => $requests->map(static function (array $item): array {
                    return [
                        'id' => $item['id'],
                        'reference_code' => $item['referenceCode'],
                        'team_name' => $item['teamName'],
                        'short_name' => $item['shortName'],
                        'country' => $item['country'] ?? null,
                        'captain_name' => $item['captainName'],
                        'captain_email' => $item['captainEmail'] ?? null,
                        'players' => array_map(static fn (array $player): array => [
                            'name' => $player['name'],
                            'game_uid' => $player['gameUid'] ?? null,
                            'role' => $player['role'] ?? 'player',
                        ], $item['players'] ?? []),
                        'player_count' => $item['playerCount'],
                        'status' => $item['status'],
                        'status_label' => $item['statusLabel'],
                        'rejection_reason' => $item['rejectionReason'],
                        'reviewed_at' => $item['reviewedAtFull'] ?? null,
                        'submitted_at' => $item['createdAtFull'] ?? null,
                        'is_registration_open' => $item['isRegistrationOpen'],
                        'approved_team' => isset($item['approvedTeam']) ? [
                            'id' => $item['approvedTeam']['id'] ?? null,
                            'name' => $item['approvedTeam']['name'] ?? null,
                            'short_name' => $item['approvedTeam']['shortName'] ?? null,
                        ] : null,
                        'tournament' => isset($item['tournament']) ? [
                            'id' => $item['tournament']['id'] ?? null,
                            'name' => $item['tournament']['name'] ?? null,
                            'slug' => $item['tournament']['slug'] ?? null,
                            'game' => $item['tournament']['game'] ?? null,
                            'mode' => $item['tournament']['mode'] ?? null,
                            'status' => $item['tournament']['status'] ?? null,
                        ] : null,
                    ];
                })->values(),
            ],
        ]);
    }

    public function form(ShowPlayerParticipationFormRequest $request): JsonResponse
    {
        $data = $request->validated();
        $tournament = $this->service->resolveTournament(
            isset($data['tournament_id']) ? (int) $data['tournament_id'] : null,
            isset($data['slug']) ? (string) $data['slug'] : null,
        );

        $userId = (int) $request->user()->id;

        return response()->json([
            'success' => true,
            'data' => $this->service->buildRegistrationForm(
                $tournament,
                $this->squadService->getAutofillOptionsForRegistration($userId),
                $this->statsService->getGameProfilesPayload($userId),
            ),
        ]);
    }

    public function store(SubmitPlayerParticipationRequest $request): JsonResponse
    {
        $data = $request->validated();
        $tournament = $this->service->resolveTournament(
            isset($data['tournament_id']) ? (int) $data['tournament_id'] : null,
            isset($data['slug']) ? (string) $data['slug'] : null,
        );

        $dto = SubmitParticipationRequestDTO::fromArray($data, (int) $request->user()->id);
        $created = $this->service->submit((int) $request->user()->id, $tournament, $dto);
        $created->loadMissing(['tournament.game', 'approvedTeam']);

        return (new PlayerParticipationRequestResource($created))
            ->additional([
                'success' => true,
                'message' => "Participation request for '{$created->team_name}' submitted. Save reference code {$created->reference_code} to track your status.",
            ])
            ->response()
            ->setStatusCode(201);
    }

    public function cancel(Request $request): JsonResponse
    {
        $data = $request->validate([
            'request_id' => ['required', 'integer', 'min:1'],
        ]);

        $this->service->cancel((int) $request->user()->id, (int) $data['request_id']);

        return response()->json([
            'success' => true,
            'message' => 'Application withdrawn successfully.',
        ]);
    }

    public function lookup(LookupPlayerParticipationRequest $request): JsonResponse
    {
        $data = $request->validated();
        $code = (string) $data['reference_code'];
        $hasTournament = (isset($data['tournament_id']) && (int) $data['tournament_id'] > 0)
            || (isset($data['slug']) && trim((string) $data['slug']) !== '');

        if ($hasTournament) {
            $tournament = $this->service->resolveTournament(
                isset($data['tournament_id']) ? (int) $data['tournament_id'] : null,
                isset($data['slug']) ? (string) $data['slug'] : null,
            );
            $result = $this->service->lookup($tournament, $code);
        } else {
            $result = $this->service->lookupAcrossTournaments($code);
        }

        return response()->json([
            'success' => true,
            'data' => $result,
        ]);
    }
}
