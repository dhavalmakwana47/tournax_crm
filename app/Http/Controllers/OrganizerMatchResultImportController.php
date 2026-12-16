<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\DTOs\ImportMatchResultsDTO;
use App\DTOs\ParseMatchResultsOcrDTO;
use App\Exceptions\MatchException;
use App\Exceptions\SpreadsheetImportValidationException;
use App\Http\Requests\Tournament\ImportMatchResultsRequest;
use App\Http\Requests\Tournament\ParseMatchResultsOcrRequest;
use App\Http\Resources\Tournament\ImportMatchResultsResource;
use App\Http\Resources\Tournament\ParseMatchResultsOcrResource;
use App\Models\GameMatch;
use App\Repositories\Contracts\MatchRepositoryInterface;
use App\Services\Tournament\MatchResultsExcelService;
use App\Services\Tournament\MatchResultsOcrService;
use App\Support\OrganizerMatchAuthorization;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class OrganizerMatchResultImportController extends Controller
{
    public function __construct(
        private readonly MatchResultsExcelService $excelService,
        private readonly MatchResultsOcrService $ocrService,
        private readonly MatchRepositoryInterface $matchRepository,
    ) {}

    public function template(Request $request, int $match): BinaryFileResponse
    {
        $item = $this->resolveAuthorizedMatch($request, $match);
        $path = $this->excelService->generateSampleWorkbook($item);

        return response()
            ->download($path, "tournax-match-{$item->id}-results-template.xlsx")
            ->deleteFileAfterSend(true);
    }

    public function export(Request $request, int $match): BinaryFileResponse
    {
        $item = $this->resolveAuthorizedMatch($request, $match);
        $path = $this->excelService->exportMatchResultsWorkbook($item);

        return response()
            ->download($path, "tournax-match-{$item->id}-results-export.xlsx")
            ->deleteFileAfterSend(true);
    }

    public function store(ImportMatchResultsRequest $request): RedirectResponse|JsonResponse
    {
        $dto = ImportMatchResultsDTO::fromRequest(
            $request->validated(),
            $request->file('file'),
            (int) $request->user()->id,
        );

        try {
            $summary = $this->excelService->import($dto);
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
        } catch (MatchException $e) {
            return back()->withErrors(['file' => $e->getMessage()]);
        }

        $message = "Imported results for {$summary['teams_recorded']} squad(s) and {$summary['players_recorded']} player(s). Leaderboards updated!";

        if ($request->expectsJson()) {
            return (new ImportMatchResultsResource($summary))
                ->additional([
                    'success'       => true,
                    'message'       => $message,
                    'import_report' => $summary['report'] ?? null,
                ])
                ->response();
        }

        $match = $this->matchRepository->findById((int) $summary['match_id']);
        $match->loadMissing(['group.round.stage', 'scrimSession']);

        if ($match->isScrimMatch()) {
            $seriesId = (int) ($match->scrimSession?->scrim_series_id
                ?? $summary['scrim_series_id']
                ?? 0);

            if ($seriesId > 0) {
                return redirect()
                    ->route('organizer.scrims.show', [
                        'scrim' => $seriesId,
                        'date' => $match->scrimSession?->session_date?->toDateString(),
                        'tab' => 'matches',
                        'results_match' => $match->id,
                    ])
                    ->with('success', $message)
                    ->with('import_report', $summary['report'] ?? null);
            }

            return back()
                ->with('success', $message)
                ->with('import_report', $summary['report'] ?? null);
        }

        return redirect()
            ->route('organizer.tournaments.show', ['tournament' => $summary['tournament_id'], 'tab' => 'matches'])
            ->with('success', $message)
            ->with('import_report', $summary['report'] ?? null);
    }

    public function ocrParse(ParseMatchResultsOcrRequest $request): JsonResponse
    {
        $dto = ParseMatchResultsOcrDTO::fromRequest(
            $request->validated(),
            array_values($request->file('images', [])),
            (int) $request->user()->id,
        );

        try {
            $result = $this->ocrService->parse($dto);
        } catch (MatchException $e) {
            return response()->json([
                'success' => false,
                'message' => $e->getMessage(),
            ], $e->getStatusCode());
        }

        return (new ParseMatchResultsOcrResource($result))
            ->additional([
                'success' => true,
            ])
            ->response();
    }

    private function resolveAuthorizedMatch(Request $request, int $matchId): GameMatch
    {
        $item = $this->matchRepository->findWithResultRelations($matchId);

        abort_unless(
            OrganizerMatchAuthorization::owns($item, $request->user()),
            403,
            'Unauthorized access to this match.',
        );

        return $item;
    }
}

