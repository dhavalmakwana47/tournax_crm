<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\DTOs\Scrim\ImportScrimTeamsDTO;
use App\Exceptions\ScrimException;
use App\Exceptions\SpreadsheetImportValidationException;
use App\Exceptions\TeamException;
use App\Http\Requests\Scrim\ImportScrimTeamsPlayersRequest;
use App\Http\Resources\Tournament\ImportTeamsPlayersResultResource;
use App\Models\ScrimSeries;
use App\Models\ScrimSession;
use App\Repositories\Contracts\ScrimRepositoryInterface;
use App\Services\Tournament\TeamExcelImportService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class OrganizerScrimTeamImportController extends Controller
{
    public function __construct(
        private readonly TeamExcelImportService $importService,
        private readonly ScrimRepositoryInterface $scrimRepository,
    ) {}

    public function template(Request $request, int $scrim): BinaryFileResponse
    {
        $series = $this->resolveAuthorizedSeries($request, $scrim);
        $path   = $this->importService->generateScrimSampleWorkbook($series);

        return response()
            ->download($path, "tournax-scrim-squads-template-{$series->id}.xlsx")
            ->deleteFileAfterSend(true);
    }

    public function export(Request $request, int $session): BinaryFileResponse
    {
        $scrimSession = $this->scrimRepository->findSessionWithSeries($session);
        abort_if(
            (int) ($scrimSession->series?->created_by ?? 0) !== (int) $request->user()->id,
            403,
            'Unauthorized access to this scrim slot.'
        );

        $path = $this->importService->exportScrimSessionWorkbook($scrimSession);

        return response()
            ->download($path, "tournax-scrim-slot-{$scrimSession->id}-squads.xlsx")
            ->deleteFileAfterSend(true);
    }

    public function store(ImportScrimTeamsPlayersRequest $request, int $session): RedirectResponse|JsonResponse
    {
        $scrimSession = $this->scrimRepository->findSessionWithSeries($session);
        $dto = ImportScrimTeamsDTO::fromRequest(
            $request->validated(),
            $request->file('file'),
            (int) $scrimSession->scrim_series_id,
            $scrimSession->id,
            (int) $request->user()->id,
        );

        try {
            $summary = $this->importService->importForScrimSession($dto);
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
        } catch (ScrimException|TeamException $e) {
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
            ->route('organizer.scrims.show', [
                'scrim' => $scrimSession->scrim_series_id,
                'date'  => $scrimSession->session_date?->toDateString(),
                'tab'   => 'squads',
            ])
            ->with('success', $message)
            ->with('import_report', $summary['report'] ?? null);
    }

    private function resolveAuthorizedSeries(Request $request, int $seriesId): ScrimSeries
    {
        $series = $this->scrimRepository->findById($seriesId);

        abort_if((int) $series->created_by !== (int) $request->user()->id, 403, 'Unauthorized access to this scrim series.');

        return $series;
    }
}

