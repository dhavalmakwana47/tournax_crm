<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\DTOs\Tournament\ReviewMatchSubmissionDTO;
use App\DTOs\Tournament\ScanMatchSubmissionOcrDTO;
use App\Exceptions\MatchException;
use App\Exceptions\MatchSubmissionException;
use App\Http\Requests\Tournament\ReviewMatchSubmissionRequest;
use App\Http\Requests\Tournament\ScanMatchSubmissionOcrRequest;
use App\Http\Resources\Tournament\MatchResultSubmissionResource;
use App\Http\Resources\Tournament\ParseMatchResultsOcrResource;
use App\Services\Tournament\MatchResultSubmissionService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response as InertiaResponse;

class OrganizerMatchProofController extends Controller
{
    public function __construct(
        private readonly MatchResultSubmissionService $submissionService,
    ) {}

    public function index(Request $request, int $match): InertiaResponse
    {
        try {
            $data = $this->submissionService->getOrganizerProofListData($match, (int) $request->user()->id);
        } catch (MatchSubmissionException $e) {
            abort($e->getStatusCode(), $e->getMessage());
        }

        return Inertia::render('Organizer/Matches/Proofs', $data);
    }

    public function review(ReviewMatchSubmissionRequest $request, int $submission): JsonResponse
    {
        $dto = ReviewMatchSubmissionDTO::fromRequest(
            $request->validated(),
            $submission,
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

    public function ocrParse(ScanMatchSubmissionOcrRequest $request, int $submission): JsonResponse
    {
        $dto = ScanMatchSubmissionOcrDTO::fromRequest(
            $request->validated(),
            $submission,
            (int) $request->user()->id,
        );

        try {
            $result = $this->submissionService->scanSubmissionWithOcr($dto);
        } catch (MatchSubmissionException|MatchException $e) {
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
}

