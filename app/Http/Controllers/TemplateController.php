<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Enums\TemplateCategoryTypeEnum;
use App\Exceptions\TemplateImportException;
use App\Http\Requests\Template\ExportTemplatesRequest;
use App\Http\Requests\Template\ImportTemplatesRequest;
use App\Models\Template;
use App\Services\AdminTemplateTransferService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Response;
use Illuminate\View\View;

class TemplateController extends Controller
{
    public function __construct(
        private readonly AdminTemplateTransferService $transferService,
    ) {}

    public function index(): View
    {
        return view('templates.index', [
            'categoryTypes' => TemplateCategoryTypeEnum::cases(),
        ]);
    }

    public function show(Template $template): View
    {
        return view('templates.show', compact('template'));
    }

    public function create(): View
    {
        return view('templates.create', [
            'categoryTypes' => TemplateCategoryTypeEnum::cases(),
        ]);
    }

    public function edit(Template $template): View
    {
        return view('templates.edit', [
            'template'      => $template,
            'categoryTypes' => TemplateCategoryTypeEnum::cases(),
        ]);
    }

    public function datatable(): JsonResponse
    {
        $templates = Template::orderBy('updated_at', 'desc')->get();

        $data = $templates->map(fn (Template $t): array => [
            'id'            => $t->id,
            'name'          => $t->name,
            'category_type' => $t->category_type?->value ?? $t->category_type,
            'thumbnail'     => $this->resolveThumbnailUrl($t->thumbnail),
            'width'         => $t->width,
            'height'        => $t->height,
            'layers_count'  => $t->layers_count,
            'created_at'    => $t->created_at?->toIso8601String(),
            'actions'       => $t->id,
        ]);

        return response()->json(['data' => $data]);
    }

    private function resolveThumbnailUrl(?string $thumbnail): ?string
    {
        if ($thumbnail === null || trim($thumbnail) === '') {
            return null;
        }

        $trimmed = trim($thumbnail);
        if (str_starts_with($trimmed, 'http://') || str_starts_with($trimmed, 'https://') || str_starts_with($trimmed, '/')) {
            return $trimmed;
        }

        return url('storage/' . ltrim($trimmed, '/'));
    }

    public function export(ExportTemplatesRequest $request): Response
    {
        $result = $this->transferService->exportMany(
            $request->resolvedCategory(),
            $request->resolvedIds(),
        );

        return $this->jsonDownloadResponse($result['filename'], $result['payload']);
    }

    public function exportOne(Template $template): Response
    {
        $result = $this->transferService->exportOne($template);

        return $this->jsonDownloadResponse($result['filename'], $result['payload']);
    }

    public function import(ImportTemplatesRequest $request): JsonResponse
    {
        try {
            $result = $this->transferService->import($request->toDTO());
        } catch (TemplateImportException $e) {
            return response()->json([
                'success' => false,
                'message' => $e->getMessage(),
                'errors'  => [$e->getMessage()],
            ], 422);
        }

        return response()->json([
            'success' => $result->created > 0 || $result->updated > 0 || $result->failed === 0,
            'message' => $result->message(),
            'summary' => $result->summary(),
            'errors'  => $result->errors,
        ], $result->failed > 0 && $result->created === 0 && $result->updated === 0 ? 422 : 200);
    }

    /**
     * @param array<string, mixed> $payload
     */
    private function jsonDownloadResponse(string $filename, array $payload): Response
    {
        $encoded = json_encode($payload, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);

        return response((string) $encoded, 200, [
            'Content-Type'        => 'application/json; charset=UTF-8',
            'Content-Disposition' => 'attachment; filename="' . $filename . '"',
        ]);
    }
}
