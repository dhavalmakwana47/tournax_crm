<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Http\Requests\Organizer\ListOrganizerTemplatesRequest;
use App\Services\OrganizerTemplateService;
use Illuminate\Http\JsonResponse;

class OrganizerTemplateController extends Controller
{
    public function __construct(
        private readonly OrganizerTemplateService $service,
    ) {}

    public function index(ListOrganizerTemplatesRequest $request): JsonResponse
    {
        $category = $request->validated('category_type');
        $payload  = $this->service->getPosterPayload(is_string($category) ? $category : null);

        return response()->json([
            'success'     => true,
            'data'        => $payload['templates'],
            'backgrounds' => $payload['backgrounds'],
        ]);
    }
}

