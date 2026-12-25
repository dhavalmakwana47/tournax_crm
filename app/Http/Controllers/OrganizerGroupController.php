<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Actions\Tournament\CreateGroupAction;
use App\DTOs\CreateGroupDTO;
use App\Enums\GroupStatus;
use App\Exceptions\IncompleteChildrenException;
use App\Exceptions\PlanQuotaException;
use App\Http\Requests\Tournament\CreateGroupRequest;
use App\Http\Requests\Tournament\DeleteGroupRequest;
use App\Http\Requests\Tournament\GenerateGroupsRequest;
use App\Http\Requests\Tournament\UpdateGroupRequest;
use App\Repositories\Contracts\GroupRepositoryInterface;
use App\Repositories\Contracts\RoundRepositoryInterface;
use App\Services\LeaderboardService;
use App\Services\PlanQuotaService;
use App\Services\Tournament\TournamentCompletionGuardService;
use Illuminate\Http\RedirectResponse;

class OrganizerGroupController extends Controller
{
    public function __construct(
        private readonly CreateGroupAction $createAction,
        private readonly GroupRepositoryInterface $groupRepository,
        private readonly RoundRepositoryInterface $roundRepository,
        private readonly LeaderboardService $leaderboardService,
        private readonly PlanQuotaService $planQuotaService,
        private readonly TournamentCompletionGuardService $completionGuard,
    ) {}

    /**
     * Store a newly created group in storage.
     */
    public function store(CreateGroupRequest $request): RedirectResponse
    {
        $data = $request->validated();
        $round = $this->roundRepository->findById((int) $data['round_id']);
        $round->loadMissing('stage.tournament', 'groups');

        if (! isset($data['display_order'])) {
            $data['display_order'] = $this->groupRepository->nextDisplayOrder($round->id);
        }

        if ($round->groups->count() >= $round->number_of_groups) {
            $this->roundRepository->update($round, ['number_of_groups' => $round->groups->count() + 1]);
            $round->refresh();
        }

        $dto = CreateGroupDTO::fromArray($data, $round->id);
        $group = $this->createAction->handle($dto, $round);

        return back()->with('success', "Group '{$group->name}' created successfully!");
    }

    /**
     * Auto-generate sequential groups (Group A, B, etc.) for a round.
     */
    public function generate(GenerateGroupsRequest $request): RedirectResponse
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
            return back()->with('error', $e->getMessage())->with('upgrade_required', true);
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
            $this->createAction->handle($dto, $round);
            $nextOrder++;
            $createdCount++;
        }

        return back()->with('success', "{$createdCount} group(s) generated successfully for {$round->name}!");
    }

    /**
     * Update the specified group in storage.
     */
    public function update(UpdateGroupRequest $request): RedirectResponse
    {
        $data = $request->validated();
        $group = $this->groupRepository->findById((int) $data['group_id']);
        $group->loadMissing('round.stage.tournament');

        unset($data['group_id']);

        try {
            $this->completionGuard->assertCanCompleteGroup($group, $data['status'] ?? null);
        } catch (IncompleteChildrenException $e) {
            return back()->with('error', $e->getMessage());
        }

        $updated = $this->groupRepository->update($group, $data);

        return back()->with('success', "Group '{$updated->name}' updated successfully!");
    }

    /**
     * Remove the specified group from storage.
     */
    public function destroy(DeleteGroupRequest $request): RedirectResponse
    {
        $group = $this->groupRepository->findById((int) $request->validated('group_id'));
        $group->loadMissing('round.stage.tournament');

        $roundId      = (int) $group->round_id;
        $stageId      = (int) $group->round->stage_id;
        $tournamentId = (int) $group->round->stage->tournament_id;

        $this->groupRepository->delete($group);

        $this->leaderboardService->recalculateFromRound($roundId, $stageId, $tournamentId);

        return back()->with('success', 'Group removed successfully.');
    }
}
