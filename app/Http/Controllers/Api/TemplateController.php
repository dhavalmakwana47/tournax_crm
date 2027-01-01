<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\Template\RenameTemplateRequest;
use App\Http\Requests\Template\StoreTemplateRequest;
use App\Http\Requests\Template\UpdateTemplateRequest;
use App\Http\Resources\TemplateResource;
use App\Models\Template;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Symfony\Component\HttpFoundation\BinaryFileResponse;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class TemplateController extends Controller
{
    /**
     * Serve a template asset file with caching headers.
     */
    public function serveAsset(string $path): Response|BinaryFileResponse
    {
        $baseDir = realpath(public_path('template_assets'));
        abort_if($baseDir === false, 404);

        $decoded = ltrim(str_replace('\\', '/', urldecode($path)), '/');
        $candidate = public_path("template_assets/{$path}");
        $real = file_exists($candidate) ? realpath($candidate) : false;

        if ($real === false) {
            $decodedCandidate = public_path("template_assets/{$decoded}");
            $real = file_exists($decodedCandidate) ? realpath($decodedCandidate) : false;
        }

        if ($real === false) {
            $real = $this->findFallbackAsset($baseDir, $decoded);
        }

        abort_unless($real !== false && str_starts_with($real, $baseDir . DIRECTORY_SEPARATOR), 404);

        $mimeType     = mime_content_type($real) ?: 'image/png';
        $lastModified = filemtime($real);
        $etag         = md5($lastModified . $real);

        if (
            request()->header('If-None-Match') === $etag ||
            request()->header('If-Modified-Since') === gmdate('D, d M Y H:i:s', $lastModified) . ' GMT'
        ) {
            return response('', 304);
        }

        return response()->file($real, [
            'Content-Type'                 => $mimeType,
            'Access-Control-Allow-Origin'  => '*',
            'Access-Control-Allow-Methods' => 'GET, OPTIONS',
            'Access-Control-Allow-Headers' => '*',
            'Cache-Control'                => 'public, max-age=604800, immutable',
            'ETag'                         => $etag,
            'Last-Modified'                => gmdate('D, d M Y H:i:s', $lastModified) . ' GMT',
        ]);
    }

    private function findFallbackAsset(string $baseDir, string $missingRelative): string|false
    {
        $filename = basename($missingRelative);
        if (str_contains($filename, '_ui_')) {
            $uiCandidate = realpath($baseDir . DIRECTORY_SEPARATOR . 'ui' . DIRECTORY_SEPARATOR . $filename);
            if ($uiCandidate !== false) {
                return $uiCandidate;
            }
        }

        $bgDir = realpath($baseDir . DIRECTORY_SEPARATOR . 'slot_list_background');
        if ($bgDir === false || ! is_dir($bgDir)) {
            return false;
        }

        $needle = strtolower(pathinfo(basename($missingRelative), PATHINFO_FILENAME));
        $tokens = array_values(array_filter(
            explode('_', $needle),
            static fn (string $tok): bool => strlen($tok) >= 4 && $tok !== 'bgmi',
        ));
        if ($tokens === []) {
            return false;
        }

        foreach (scandir($bgDir) ?: [] as $entry) {
            if ($entry === '.' || $entry === '..') {
                continue;
            }
            $lower = strtolower($entry);
            $allMatch = true;
            foreach ($tokens as $tok) {
                if (! str_contains($lower, $tok)) {
                    $allMatch = false;
                    break;
                }
            }
            if ($allMatch) {
                return realpath($bgDir . DIRECTORY_SEPARATOR . $entry);
            }
        }

        return false;
    }

    /**
     * Display a paginated listing of templates.
     */
    public function index(Request $request): JsonResponse
    {
        $perPage      = (int) $request->query('per_page', 10);
        $search       = $request->query('search');
        $categoryType = $request->query('category_type', 'slot_list');

        $query = Template::query()->orderBy('updated_at', 'desc');

        if (! empty($search)) {
            $query->where('name', 'like', '%' . $search . '%');
        }

        if (! empty($categoryType) && $categoryType !== 'all') {
            $query->where('category_type', $categoryType);
        }

        $paginator = $query->paginate($perPage);

        return response()->json([
            'success'    => true,
            'data'       => TemplateResource::collection($paginator->items()),
            'pagination' => [
                'current_page' => $paginator->currentPage(),
                'per_page'     => $paginator->perPage(),
                'total'        => $paginator->total(),
                'last_page'    => $paginator->lastPage(),
            ],
        ]);
    }

    /**
     * Store a newly created template in storage.
     */
    public function store(StoreTemplateRequest $request): JsonResponse
    {
        $validated = $request->validated();
        
        $thumbnailPath = $this->handleThumbnailUpload($request);
        if ($thumbnailPath !== null) {
            $validated['thumbnail'] = $thumbnailPath;
        }

        $jsonData = $validated['json_data'];
        if (is_string($jsonData)) {
            $decoded = json_decode($jsonData, true);
            if (is_array($decoded)) {
                $jsonData = $decoded;
            }
        }

        $width = $validated['width'] ?? ($jsonData['canvasSpec']['width'] ?? 1080);
        $height = $validated['height'] ?? ($jsonData['canvasSpec']['height'] ?? 1920);
        $layersCount = $validated['layers_count'] ?? (isset($jsonData['layers']) ? count($jsonData['layers']) : 0);
        $categoryType = $validated['category_type'] ?? ($jsonData['category_type'] ?? ($jsonData['categoryType'] ?? 'slot_list'));

        $template = Template::create([
            'name'          => $validated['name'],
            'category_type' => $categoryType,
            'thumbnail'     => $validated['thumbnail'] ?? null,
            'width'         => (int) $width,
            'height'        => (int) $height,
            'layers_count'  => (int) $layersCount,
            'json_data'     => $jsonData,
        ]);

        return response()->json([
            'success' => true,
            'data'    => new TemplateResource($template),
            'message' => 'Template created successfully',
        ], 201);
    }

    /**
     * Display the specified template.
     */
    public function show(string $id): JsonResponse
    {
        $template = Template::find($id);

        if (! $template) {
            return response()->json([
                'success' => false,
                'message' => 'Template not found',
            ], 404);
        }

        return response()->json([
            'success' => true,
            'data'    => new TemplateResource($template),
        ]);
    }

    /**
     * Update the specified template in storage.
     */
    public function update(UpdateTemplateRequest $request, string $id): JsonResponse
    {
        $template = Template::find($id);

        if (! $template) {
            return response()->json([
                'success' => false,
                'message' => 'Template not found',
            ], 404);
        }

        $validated = $request->validated();

        $thumbnailPath = $this->handleThumbnailUpload($request);
        if ($thumbnailPath !== null) {
            $validated['thumbnail'] = $thumbnailPath;
        }

        if (isset($validated['json_data'])) {
            $jsonData = $validated['json_data'];
            if (is_string($jsonData)) {
                $decoded = json_decode($jsonData, true);
                if (is_array($decoded)) {
                    $jsonData = $decoded;
                }
            }
            $validated['json_data'] = $jsonData;

            if (! isset($validated['width']) && isset($jsonData['canvasSpec']['width'])) {
                $validated['width'] = (int) $jsonData['canvasSpec']['width'];
            }
            if (! isset($validated['height']) && isset($jsonData['canvasSpec']['height'])) {
                $validated['height'] = (int) $jsonData['canvasSpec']['height'];
            }
            if (! isset($validated['layers_count']) && isset($jsonData['layers'])) {
                $validated['layers_count'] = count($jsonData['layers']);
            }
            if (! isset($validated['category_type']) && (isset($jsonData['category_type']) || isset($jsonData['categoryType']))) {
                $validated['category_type'] = $jsonData['category_type'] ?? $jsonData['categoryType'];
            }
        }

        $template->update($validated);

        return response()->json([
            'success' => true,
            'data'    => new TemplateResource($template),
            'message' => 'Template updated successfully',
        ]);
    }

    /**
     * Remove the specified template from storage.
     */
    public function destroy(string $id): JsonResponse
    {
        $template = Template::find($id);

        if (! $template) {
            return response()->json([
                'success' => false,
                'message' => 'Template not found',
            ], 404);
        }

        $template->delete();

        return response()->json([
            'success' => true,
            'message' => 'Template deleted successfully',
        ]);
    }

    /**
     * Duplicate the specified template.
     */
    public function duplicate(string $id): JsonResponse
    {
        $template = Template::find($id);

        if (! $template) {
            return response()->json([
                'success' => false,
                'message' => 'Template not found',
            ], 404);
        }

        $duplicate = $template->replicate();
        $duplicate->name = 'Copy of ' . $template->name;
        $duplicate->created_at = now();
        $duplicate->updated_at = now();
        $duplicate->save();

        return response()->json([
            'success' => true,
            'data'    => new TemplateResource($duplicate),
            'message' => 'Template duplicated successfully',
        ]);
    }

    /**
     * Rename the specified template.
     */
    public function rename(RenameTemplateRequest $request, string $id): JsonResponse
    {
        $template = Template::find($id);

        if (! $template) {
            return response()->json([
                'success' => false,
                'message' => 'Template not found',
            ], 404);
        }

        $template->update(['name' => $request->validated('name')]);

        return response()->json([
            'success' => true,
            'data'    => new TemplateResource($template),
            'message' => 'Template renamed successfully',
        ]);
    }

    /**
     * Helper to process thumbnail uploads (file or base64 string).
     */
    private function handleThumbnailUpload(Request $request): ?string
    {
        if ($request->hasFile('thumbnail')) {
            $file = $request->file('thumbnail');
            return $file->store('templates/thumbnails', 'public');
        }

        $thumbnailStr = $request->input('thumbnail');
        if (is_string($thumbnailStr) && Str::startsWith($thumbnailStr, 'data:image')) {
            try {
                $imageParts = explode(';base64,', $thumbnailStr);
                $imageTypeAux = explode('image/', $imageParts[0]);
                $imageType = $imageTypeAux[1] ?? 'png';
                $imageBase64 = base64_decode($imageParts[1]);
                $fileName = 'templates/thumbnails/' . Str::uuid() . '.' . $imageType;

                Storage::disk('public')->put($fileName, $imageBase64);
                return $fileName;
            } catch (\Throwable $e) {
                // Return original string fallback
            }
        }

        return is_string($thumbnailStr) ? $thumbnailStr : null;
    }
}
