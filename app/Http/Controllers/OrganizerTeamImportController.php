<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\DTOs\ImportTeamsPlayersDTO;
use App\Exceptions\SpreadsheetImportValidationException;
use App\Exceptions\TeamException;
use App\Http\Requests\Tournament\ImportTeamsPlayersRequest;
use App\Http\Resources\Tournament\ImportTeamsPlayersResultResource;
use App\Models\Tournament;
use App\Repositories\Contracts\TournamentRepositoryInterface;
use App\Services\Tournament\TeamExcelImportService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class OrganizerTeamImportController extends Controller
{
    public function __construct(
        private readonly TeamExcelImportService $importService,
        private readonly TournamentRepositoryInterface $tournamentRepository,
    ) {}

    public function template(Request $request, int $tournament): BinaryFileResponse
    {
        $item = $this->resolveAuthorizedTournament($request, $tournament);
        $path = $this->importService->generateSampleWorkbook($item);

        return response()
            ->download($path, "tournax-squads-template-{$item->id}.xlsx")
            ->deleteFileAfterSend(true);
    }

    public function export(Request $request, int $tournament): BinaryFileResponse
    {
        $item = $this->resolveAuthorizedTournament($request, $tournament);
        $path = $this->importService->exportTournamentWorkbook($item);

        return response()
            ->download($path, "tournax-squads-export-{$item->id}.xlsx")
            ->deleteFileAfterSend(true);
    }

    private function resolveAuthorizedTournament(Request $request, int $tournamentId): Tournament
    {
        $item = $this->tournamentRepository->findById($tournamentId);

        abort_if((int) $item->created_by !== (int) $request->user()->id, 403, 'Unauthorized access to this tournament.');

        return $item;
    }

    public function store(ImportTeamsPlayersRequest $request): RedirectResponse|JsonResponse
    {
        $dto = ImportTeamsPlayersDTO::fromRequest(
            $request->validated(),
            $request->file('file'),
            (int) $request->user()->id,
        );

        try {
            $summary = $this->importService->import($dto);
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
        } catch (TeamException $e) {
            return back()->withErrors(['file' => $e->getMessage()]);
        }

        $skippedSuffix = $summary['teams_skipped'] > 0
            ? " ({$summary['teams_skipped']} existing squad(s) skipped)"
            : '';

        $message = "Imported {$summary['teams_created']} squad(s) and {$summary['players_created']} player(s){$skippedSuffix}.";

        if ($request->expectsJson()) {
            return (new ImportTeamsPlayersResultResource($summary))
                ->additional([
                    'success'       => true,
                    'message'       => $message,
                    'import_report' => $summary['report'] ?? null,
                ])
                ->response();
        }

        return redirect()
            ->route('organizer.tournaments.show', ['tournament' => $dto->tournamentId, 'tab' => 'teams'])
            ->with('success', $message)
            ->with('import_report', $summary['report'] ?? null);
    }
}

