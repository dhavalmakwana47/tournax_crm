<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Resources\V1\WidgetTemplateResource;
use App\Services\WidgetService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Support\Facades\Log;

class WidgetController extends Controller
{
    public function __construct(
        protected WidgetService $widgetService
    ) {}

    /**
     * List all supported widget types.
     */
    public function indexTypes(): JsonResponse
    {
        $types = $this->widgetService->getActiveTypes();

        return response()->json([
            'success' => true,
            'data' => $types,
        ]);
    }

    /**
     * List all widget categories.
     */
    public function indexCategories(): JsonResponse
    {
        $categories = $this->widgetService->getCategories();

        return response()->json([
            'success' => true,
            'data' => $categories,
        ]);
    }

    /**
     * List published templates with optional filtering.
     */
    public function indexTemplates(Request $request): AnonymousResourceCollection
    {
        $typeSlug = $request->query('type');
        $categorySlug = $request->query('category');
        $user = $request->user();

        // Check if user is subscribed to access premium designs
        $includePremium = $user ? (bool) $user->is_subscribed : false;

        $templates = $this->widgetService->getTemplates($typeSlug, $categorySlug, $includePremium);
        Log::info("Index Templates:" . json_encode(WidgetTemplateResource::collection($templates), JSON_PRETTY_PRINT));

        return WidgetTemplateResource::collection($templates);
    }

    /**
     * Get details of a single template with ETag support.
     */
    public function showTemplate(Request $request, string $slug): JsonResponse|WidgetTemplateResource
    {
        $template = $this->widgetService->findTemplateBySlug($slug);

        if (!$template) {
            return response()->json([
                'success' => false,
                'message' => 'Widget template not found.',
            ], 404);
        }

        // Check ETag for 304 Not Modified
        $etag = '"' . $template->checksum_sha256 . '"';
        $clientEtag = $request->header('If-None-Match');

        if ($clientEtag && trim($clientEtag) === $etag) {
            return response()->json(null, 304);
        }

        return (new WidgetTemplateResource($template))
            ->response()
            ->withHeaders([
                'ETag' => $etag,
                'Cache-Control' => 'public, max-age=3600',
            ]);
    }

    /**
     * Batch sync client template manifests.
     */
    public function syncManifest(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'versions' => 'array',
            'versions.*' => 'string', // map of slug => checksum_sha256
        ]);

        $manifest = $this->widgetService->buildSyncManifest($validated['versions'] ?? []);

        return response()->json([
            'success' => true,
            'data' => $manifest,
        ]);
    }
}
