<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\Player;

use App\Exceptions\PublicPlayerNotFoundException;
use App\Http\Controllers\Controller;
use App\Services\Player\PublicPlayerResumeService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class PublicPlayerProfileController extends Controller
{
    public function __construct(
        private readonly PublicPlayerResumeService $resumeService,
    ) {}

    public function show(Request $request): JsonResponse
    {
        $request->merge([
            'username' => ltrim(trim((string) $request->input('username', '')), '@'),
        ]);

        $validated = $request->validate([
            'username' => ['required', 'string', 'min:1', 'max:80', 'regex:/^[a-zA-Z0-9_.-]+$/'],
        ]);

        $username = (string) $validated['username'];

        try {
            $resume = $this->resumeService->getByUsername($username);
        } catch (PublicPlayerNotFoundException $e) {
            return response()->json([
                'success' => false,
                'message' => $e->getMessage(),
            ], $e->getStatusCode());
        }

        return response()->json([
            'success' => true,
            'data' => $resume,
        ]);
    }
}
