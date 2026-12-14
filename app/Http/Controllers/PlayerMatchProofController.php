<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\DTOs\Player\SubmitMatchProofDTO;
use App\Exceptions\MatchSubmissionException;
use App\Http\Requests\Player\SubmitMatchProofRequest;
use App\Http\Resources\Tournament\MatchResultSubmissionResource;
use App\Services\Tournament\MatchResultSubmissionService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;

class PlayerMatchProofController extends Controller
{
    public function __construct(
        private readonly MatchResultSubmissionService $submissionService,
    ) {}

    public function store(SubmitMatchProofRequest $request): JsonResponse|RedirectResponse
    {
        $dto = SubmitMatchProofDTO::fromRequest(
            $request->validated(),
            array_values($request->file('images', [])),
        );

        try {
            $submission = $this->submissionService->submitProof((int) $request->user()->id, $dto);
        } catch (MatchSubmissionException $e) {
            if ($request->expectsJson()) {
                return response()->json([
                    'success' => false,
                    'message' => $e->getMessage(),
                ], $e->getStatusCode());
            }

            return back()->withErrors(['submission' => $e->getMessage()]);
        }

        $message = $dto->type->value === 'dispute'
            ? 'Score dispute & screenshots submitted to the organizer.'
            : 'Match proof screenshots uploaded successfully.';

        if ($request->expectsJson()) {
            return (new MatchResultSubmissionResource($submission))
                ->additional([
                    'success' => true,
                    'message' => $message,
                ])
                ->response()
                ->setStatusCode(201);
        }

        return back()->with('success', $message);
    }
}

