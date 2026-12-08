<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Actions\Tournament\AutoDistributeTeamsAction;
use App\Actions\Tournament\BulkAssignGroupTeamsAction;
use App\Actions\Tournament\ResetGroupSeedingAction;
use App\DTOs\AutoDistributeTeamsDTO;
use App\DTOs\BulkAssignGroupTeamsDTO;
use App\DTOs\ImportRoundSeedingDTO;
use App\DTOs\ResetGroupSeedingDTO;
use App\Exceptions\GroupException;
use App\Exceptions\PlanQuotaException;
use App\Exceptions\SpreadsheetImportValidationException;
use App\Http\Requests\Tournament\AutoDistributeTeamsRequest;
use App\Http\Requests\Tournament\BulkAssignGroupTeamsRequest;
use App\Http\Requests\Tournament\ImportRoundSeedingRequest;
use App\Http\Requests\Tournament\ResetGroupSeedingRequest;
use App\Http\Resources\Tournament\ImportRoundSeedingResultResource;
use App\Models\Round;
use App\Repositories\Contracts\RoundRepositoryInterface;
use App\Services\Tournament\RoundSeedingExcelService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class OrganizerSeedingController extends Controller
{
    public function __construct(
        private readonly BulkAssignGroupTeamsAction $bulkAssignAction,
        private readonly AutoDistributeTeamsAction $autoDistributeAction,
        private readonly ResetGroupSeedingAction $resetGroupAction,
        private readonly RoundSeedingExcelService $seedingExcelService,
        private readonly RoundRepositoryInterface $roundRepository,
    ) {}

    /**
     * Bulk-assign selected squads into a single lobby group.
     */
    public function bulkAssign(BulkAssignGroupTeamsRequest $request): RedirectResponse
    {
        $dto = BulkAssignGroupTeamsDTO::fromArray($request->validated());

        try {
            $result = $this->bulkAssignAction->handle($dto);
        } catch (PlanQuotaException $e) {
            return back()->with('error', $e->getMessage())->with('upgrade_required', true);
        }

        $message = $result['assigned'] > 0
            ? "{$result['assigned']} squad(s) assigned to {$result['group_name']}!"
            : "Selected squads are already assigned to {$result['group_name']}.";

        return redirect()
            ->route('organizer.tournaments.show', $result['tournament_id'])
            ->with('success', $message);
    }

    /**
     * Evenly or randomly distribute unassigned tournament squads across a round's groups.
     */
    public function autoDistribute(AutoDistributeTeamsRequest $request): RedirectResponse
    {
        $dto = AutoDistributeTeamsDTO::fromArray($request->validated());

        try {
            $result = $this->autoDistributeAction->handle($dto);
        } catch (PlanQuotaException $e) {
            return back()->with('error', $e->getMessage())->with('upgrade_required', true);
        } catch (GroupException $e) {
            return back()->with('error', $e->getMessage());
        }

        $message = $result['assigned'] > 0
            ? "{$result['assigned']} unassigned squad(s) distributed across {$result['round_name']} lobbies!"
            : "All registered squads are already assigned in {$result['round_name']}.";

        return redirect()
            ->route('organizer.tournaments.show', $result['tournament_id'])
            ->with('success', $message);
    }

    /**
     * Unassign all squads from a single lobby group so the organizer can re-seed it cleanly.
     */
    public function resetGroup(ResetGroupSeedingRequest $request): RedirectResponse
    {
        $dto = ResetGroupSeedingDTO::fromArray($request->validated());

        try {
            $result = $this->resetGroupAction->handle($dto);
        } catch (GroupException $e) {
            return back()->with('error', $e->getMessage());
        }

        $message = $result['removed'] > 0
            ? "Reset seeding for {$result['group_name']}: {$result['removed']} squad(s) unassigned."
            : "{$result['group_name']} is already empty.";

        return redirect()
            ->route('organizer.tournaments.show', ['tournament' => $result['tournament_id'], 'tab' => 'seeding'])
            ->with('success', $message);
    }

    /**
     * Download a sample .xlsx seeding template pre-filled with the round's groups.
     */
    public function template(Request $request, int $round): BinaryFileResponse
    {
        $item = $this->resolveAuthorizedRound($request, $round);
        $path = $this->seedingExcelService->generateSampleWorkbook($item);

        return response()
            ->download($path, "tournax-seeding-template-round-{$item->id}.xlsx")
            ->deleteFileAfterSend(true);
    }

    /**
     * Export the round's current lobby group seeding as an import-compatible .xlsx file.
     */
    public function export(Request $request, int $round): BinaryFileResponse
    {
        $item = $this->resolveAuthorizedRound($request, $round);
        $path = $this->seedingExcelService->exportRoundSeedingWorkbook($item);

        return response()
            ->download($path, "tournax-seeding-export-round-{$item->id}.xlsx")
            ->deleteFileAfterSend(true);
    }

    /**
     * Import lobby group seeding from an uploaded .xlsx or .csv file.
     */
    public function import(ImportRoundSeedingRequest $request): RedirectResponse|JsonResponse
    {
        $dto = ImportRoundSeedingDTO::fromRequest(
            $request->validated(),
            $request->file('file'),
            (int) $request->user()->id,
        );

        try {
            $summary = $this->seedingExcelService->import($dto);
        } catch (SpreadsheetImportValidationException $e) {
            if ($request->expectsJson()) {
                return response()->json([
                    'success'       => false,
                    'message'       => $e->getMessage(),
                    'errors'        => $e->errors(),
                    'import_report' => $e->report,
                ], 422);
            }

            $request->session()->flash('import_report', $e->report);
            throw $e;
        } catch (PlanQuotaException $e) {
            return back()->with('error', $e->getMessage())->with('upgrade_required', true);
        } catch (GroupException $e) {
            return back()->withErrors(['file' => $e->getMessage()]);
        }

        $message = $this->buildImportMessage($summary);

        if ($request->expectsJson()) {
            return (new ImportRoundSeedingResultResource($summary))
                ->additional([
                    'success'       => true,
                    'message'       => $message,
                    'import_report' => $summary['report'] ?? null,
                ])
                ->response();
        }

        return redirect()
            ->route('organizer.tournaments.show', ['tournament' => $summary['tournament_id'], 'tab' => 'seeding'])
            ->with('success', $message)
            ->with('import_report', $summary['report'] ?? null);
    }

    private function resolveAuthorizedRound(Request $request, int $roundId): Round
    {
        $item = $this->roundRepository->findWithSeedingRelations($roundId);

        abort_if((int) $item->stage?->tournament?->created_by !== (int) $request->user()->id, 403, 'Unauthorized access to this round.');

        return $item;
    }

    /**
     * @param array{assigned: int, updated: int, skipped: int, round_name: string} $summary
     */
    private function buildImportMessage(array $summary): string
    {
        $parts = [];
        if ($summary['assigned'] > 0) {
            $parts[] = "{$summary['assigned']} assigned";
        }
        if ($summary['updated'] > 0) {
            $parts[] = "{$summary['updated']} moved/updated";
        }
        if ($summary['skipped'] > 0) {
            $parts[] = "{$summary['skipped']} skipped";
        }

        $detail = $parts !== [] ? implode(', ', $parts) : 'no changes';

        return "Seeding imported for {$summary['round_name']}: {$detail}.";
    }
}

