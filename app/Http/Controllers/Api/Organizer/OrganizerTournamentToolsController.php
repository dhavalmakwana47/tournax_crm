<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\Organizer;

use App\Actions\Tournament\AutoDistributeTeamsAction;
use App\Actions\Tournament\CreateGroupAction;
use App\Actions\Tournament\GenerateMatchesAction;
use App\Actions\Tournament\GenerateRoundRobinMatchesAction;
use App\Actions\Tournament\ResetGroupSeedingAction;
use App\DTOs\AutoDistributeTeamsDTO;
use App\DTOs\CreateGroupDTO;
use App\DTOs\GenerateMatchesDTO;
use App\DTOs\ResetGroupSeedingDTO;
use App\DTOs\Tournament\ReviewMatchSubmissionDTO;
use App\Enums\GroupStatus;
use App\Enums\PollStatus;
use App\Exceptions\GroupException;
use App\Exceptions\MatchSubmissionException;
use App\Exceptions\PlanQuotaException;
use App\Exceptions\TournamentPollException;
use App\Http\Controllers\Controller;
use App\Http\Requests\Tournament\AutoDistributeTeamsRequest;
use App\Http\Requests\Tournament\CreateTournamentPollRequest;
use App\Http\Requests\Tournament\GenerateGroupsRequest;
use App\Http\Requests\Tournament\GenerateMatchesRequest;
use App\Http\Requests\Tournament\GenerateRoundRobinMatchesRequest;
use App\Http\Requests\Tournament\ResetGroupSeedingRequest;
use App\Http\Requests\Tournament\ReviewMatchSubmissionRequest;
use App\Http\Requests\Tournament\UpdateTournamentPollRequest;
use App\Http\Requests\Tournament\UpdateTournamentPollStatusRequest;
use App\Http\Resources\Tournament\MatchResultSubmissionResource;
use App\Http\Resources\Tournament\TournamentPollResource;
use App\Repositories\Contracts\GroupRepositoryInterface;
use App\Repositories\Contracts\RoundRepositoryInterface;
use App\Repositories\Contracts\TournamentRepositoryInterface;
use App\Services\PlanQuotaService;
use App\Services\Tournament\MatchResultSubmissionService;
use App\Services\TournamentPollService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class OrganizerTournamentToolsController extends Controller
{
    public function __construct(
        private readonly MatchResultSubmissionService $submissionService,
        private readonly TournamentRepositoryInterface $tournamentRepository,
        private readonly TournamentPollService $pollService,
        private readonly CreateGroupAction $createGroupAction,
        private readonly GroupRepositoryInterface $groupRepository,
        private readonly RoundRepositoryInterface $roundRepository,
        private readonly PlanQuotaService $planQuotaService,
        private readonly AutoDistributeTeamsAction $autoDistributeAction,
        private readonly ResetGroupSeedingAction $resetGroupAction,
        private readonly GenerateMatchesAction $generateMatchesAction,
        private readonly GenerateRoundRobinMatchesAction $roundRobinAction,
    ) {}

    // ── Match Proofs & Disputes ──

    public function proofs(Request $request): JsonResponse
    {
        $matchId = (int) $request->validate([
            'match_id' => ['required', 'integer', 'min:1'],
        ])['match_id'];

        try {
            $data = $this->submissionService->getOrganizerProofListData($matchId, (int) $request->user()->id);
        } catch (MatchSubmissionException $e) {
            return response()->json([
                'success' => false,
                'message' => $e->getMessage(),
            ], $e->getStatusCode());
        }

        return response()->json([
            'success' => true,
            'data'    => $data,
        ]);
    }

    public function reviewProof(ReviewMatchSubmissionRequest $request): JsonResponse
    {
        $submissionId = (int) $request->validate([
            'submission_id' => ['required', 'integer', 'min:1'],
        ])['submission_id'];

        $dto = ReviewMatchSubmissionDTO::fromRequest(
            $request->validated(),
            $submissionId,
            (int) $request->user()->id,
        );

        try {
            $updated = $this->submissionService->reviewSubmission($dto);
        } catch (MatchSubmissionException $e) {
            return response()->json([
                'success' => false,
                'message' => $e->getMessage(),
            ], $e->getStatusCode());
        }

        return (new MatchResultSubmissionResource($updated))
            ->additional([
                'success' => true,
                'message' => 'Submission review status updated.',
            ])
            ->response();
    }

    // ── Tournament Polls CRUD ──

    public function polls(Request $request): JsonResponse
    {
        $tournamentId = (int) $request->validate([
            'tournament_id' => ['required', 'integer', 'exists:tournaments,id'],
        ])['tournament_id'];

        $tournament = $this->tournamentRepository->findById($tournamentId);
        abort_if((int) $tournament->created_by !== (int) $request->user()->id, 403, 'Unauthorized.');

        return response()->json([
            'success' => true,
            'data'    => $this->pollService->listForOrganizer($tournament),
        ]);
    }

    public function storePoll(CreateTournamentPollRequest $request): JsonResponse
    {
        $tournamentId = (int) $request->validate([
            'tournament_id' => ['required', 'integer', 'exists:tournaments,id'],
        ])['tournament_id'];

        $tournament = $this->tournamentRepository->findById($tournamentId);
        abort_if((int) $tournament->created_by !== (int) $request->user()->id, 403, 'Unauthorized.');

        try {
            $poll = $this->pollService->createPoll($tournament, $request->toDTO());

            return response()->json([
                'success' => true,
                'message' => 'Poll created successfully.',
                'data'    => (new TournamentPollResource($poll))->resolve(),
            ], 201);
        } catch (TournamentPollException $e) {
            $code = str_contains(strtolower($e->getMessage()), 'authorized') ? 403 : 422;

            return response()->json(['success' => false, 'message' => $e->getMessage()], $code);
        }
    }

    public function updatePoll(UpdateTournamentPollRequest $request): JsonResponse
    {
        $meta = $request->validate([
            'tournament_id' => ['required', 'integer', 'exists:tournaments,id'],
            'poll_id'       => ['required', 'integer', 'min:1'],
        ]);

        $tournament = $this->tournamentRepository->findById((int) $meta['tournament_id']);
        abort_if((int) $tournament->created_by !== (int) $request->user()->id, 403, 'Unauthorized.');

        try {
            $updated = $this->pollService->updatePoll($tournament, (int) $meta['poll_id'], $request->toUpdateDTO());

            return response()->json([
                'success' => true,
                'message' => 'Poll updated successfully.',
                'data'    => (new TournamentPollResource($updated))->resolve(),
            ]);
        } catch (TournamentPollException $e) {
            $code = str_contains(strtolower($e->getMessage()), 'authorized') ? 403 : 422;

            return response()->json(['success' => false, 'message' => $e->getMessage()], $code);
        }
    }

    public function togglePollStatus(UpdateTournamentPollStatusRequest $request): JsonResponse
    {
        $meta = $request->validate([
            'tournament_id' => ['required', 'integer', 'exists:tournaments,id'],
            'poll_id'       => ['required', 'integer', 'min:1'],
        ]);

        $tournament = $this->tournamentRepository->findById((int) $meta['tournament_id']);
        abort_if((int) $tournament->created_by !== (int) $request->user()->id, 403, 'Unauthorized.');

        $status = PollStatus::from((string) $request->validated('status'));

        try {
            $updated = $this->pollService->toggleStatus($tournament, (int) $meta['poll_id'], $status, (int) $request->user()->id);

            return response()->json([
                'success' => true,
                'message' => $status === PollStatus::Active ? 'Poll reopened.' : 'Poll closed.',
                'data'    => (new TournamentPollResource($updated))->resolve(),
            ]);
        } catch (TournamentPollException $e) {
            $code = str_contains(strtolower($e->getMessage()), 'authorized') ? 403 : 422;

            return response()->json(['success' => false, 'message' => $e->getMessage()], $code);
        }
    }

    public function destroyPoll(Request $request): JsonResponse
    {
        $meta = $request->validate([
            'tournament_id' => ['required', 'integer', 'exists:tournaments,id'],
            'poll_id'       => ['required', 'integer', 'min:1'],
        ]);

        $tournament = $this->tournamentRepository->findById((int) $meta['tournament_id']);
        abort_if((int) $tournament->created_by !== (int) $request->user()->id, 403, 'Unauthorized.');

        try {
            $this->pollService->deletePoll($tournament, (int) $meta['poll_id'], (int) $request->user()->id);

            return response()->json([
                'success' => true,
                'message' => 'Poll deleted.',
            ]);
        } catch (TournamentPollException $e) {
            $code = str_contains(strtolower($e->getMessage()), 'authorized') ? 403 : 422;

            return response()->json(['success' => false, 'message' => $e->getMessage()], $code);
        }
    }

    // ── Bulk Generators & Seeding ──

    public function generateGroups(GenerateGroupsRequest $request): JsonResponse
    {
        $round = $this->roundRepository->findById((int) $request->validated('round_id'));
        $round->loadMissing('stage.tournament', 'groups');

        try {
            $this->planQuotaService->assertFeatureEnabled(
                (int) $round->stage->tournament->created_by,
                'allow_auto_generate',
                'Auto-generating lobby groups',
            );
        } catch (PlanQuotaException $e) {
            return response()->json([
                'success'          => false,
                'message'          => $e->getMessage(),
                'upgrade_required' => true,
            ], 403);
        }

        $count = (int) ($request->validated('count') ?? $round->number_of_groups);
        if ($count > $round->number_of_groups) {
            $this->roundRepository->update($round, ['number_of_groups' => $count]);
            $round->refresh();
        }

        $existingCount = $round->groups->count();
        $toCreateCount = max(0, $count - $existingCount);
        $existingNames = $round->groups
            ->pluck('name')
            ->map(static fn (string $name): string => strtolower(trim($name)))
            ->all();

        $nextOrder = $this->groupRepository->nextDisplayOrder($round->id);
        $letters = range('A', 'Z');
        $letterIndex = 0;
        $createdCount = 0;

        for ($i = 0; $i < $toCreateCount; $i++) {
            do {
                $suffix = $letters[$letterIndex] ?? (string) ($letterIndex + 1);
                $candidateName = "Group {$suffix}";
                $letterIndex++;
            } while (in_array(strtolower($candidateName), $existingNames, true));

            $existingNames[] = strtolower($candidateName);

            $dto = new CreateGroupDTO(
                roundId: $round->id,
                name: $candidateName,
                displayOrder: $nextOrder,
                status: GroupStatus::Pending,
            );
            $this->createGroupAction->handle($dto, $round);
            $nextOrder++;
            $createdCount++;
        }

        return response()->json([
            'success' => true,
            'message' => "{$createdCount} group(s) generated successfully for {$round->name}!",
            'data'    => ['created' => $createdCount],
        ]);
    }

    public function autoDistribute(AutoDistributeTeamsRequest $request): JsonResponse
    {
        $dto = AutoDistributeTeamsDTO::fromArray($request->validated());

        try {
            $result = $this->autoDistributeAction->handle($dto);
        } catch (PlanQuotaException $e) {
            return response()->json([
                'success'          => false,
                'message'          => $e->getMessage(),
                'upgrade_required' => true,
            ], 403);
        } catch (GroupException $e) {
            return response()->json(['success' => false, 'message' => $e->getMessage()], 422);
        }

        return response()->json([
            'success' => true,
            'message' => $result['assigned'] > 0
                ? "{$result['assigned']} unassigned squad(s) distributed across {$result['round_name']} groups!"
                : "All registered squads are already assigned in {$result['round_name']}.",
            'data'    => $result,
        ]);
    }

    public function resetGroupSeeding(ResetGroupSeedingRequest $request): JsonResponse
    {
        $dto = ResetGroupSeedingDTO::fromArray($request->validated());

        try {
            $result = $this->resetGroupAction->handle($dto);
        } catch (GroupException $e) {
            return response()->json(['success' => false, 'message' => $e->getMessage()], 422);
        }

        return response()->json([
            'success' => true,
            'message' => $result['removed'] > 0
                ? "Reset seeding for {$result['group_name']}: {$result['removed']} squad(s) unassigned."
                : "{$result['group_name']} is already empty.",
            'data'    => $result,
        ]);
    }

    public function generateMatches(GenerateMatchesRequest $request): JsonResponse
    {
        $dto = GenerateMatchesDTO::fromArray($request->validated());

        try {
            $result = $this->generateMatchesAction->handle($dto);
        } catch (PlanQuotaException $e) {
            return response()->json([
                'success'          => false,
                'message'          => $e->getMessage(),
                'upgrade_required' => true,
            ], 403);
        }

        return response()->json([
            'success' => true,
            'message' => "{$result['created']} match(es) scheduled successfully!",
            'data'    => $result,
        ]);
    }

    public function generateRoundRobin(GenerateRoundRobinMatchesRequest $request): JsonResponse
    {
        $data = $request->validated();
        $scheduledAt = ! empty($data['scheduled_at'])
            ? new \DateTimeImmutable((string) $data['scheduled_at'])
            : null;

        try {
            $result = $this->roundRobinAction->handle(
                roundId: (int) $data['round_id'],
                groupIds: array_map('intval', (array) $data['group_ids']),
                hostGroupId: isset($data['host_group_id']) ? (int) $data['host_group_id'] : null,
                map: $data['map'] ?? null,
                scheduledAt: $scheduledAt,
            );
        } catch (GroupException $e) {
            return response()->json(['success' => false, 'message' => $e->getMessage()], 422);
        }

        return response()->json([
            'success' => true,
            'message' => "Created 1 match with {$result['slotted']} squad(s) slotted from the selected groups.",
            'data'    => $result,
        ]);
    }
}
