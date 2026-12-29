<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\DTO\TemplateWriteDTO;
use App\Enums\TemplateCategoryTypeEnum;
use App\Exceptions\TemplateImportException;
use App\Http\Requests\Template\ExportTemplatesRequest;
use App\Http\Requests\Template\ImportTemplatesRequest;
use App\Http\Requests\Template\StoreTemplateRequest;
use App\Http\Requests\Template\UpdateTemplateRequest;
use App\Http\Resources\TemplateResource;
use App\Models\Template;
use App\Services\AdminTemplateService;
use App\Services\AdminTemplateTransferService;
use App\Services\OrganizerTemplateService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Response;
use Illuminate\View\View;

class TemplateController extends Controller
{
    public function __construct(
        private readonly AdminTemplateService $templateService,
        private readonly AdminTemplateTransferService $transferService,
        private readonly OrganizerTemplateService $posterService,
    ) {}

    public function index(): View
    {
        return view('templates.index', [
            'categoryTypes' => TemplateCategoryTypeEnum::cases(),
        ]);
    }

    public function show(Template $template): View
    {
        return view('templates.show', [
            'template'     => $template,
            'thumbnailUrl' => $this->posterService->resolveThumbnailUrl($template->thumbnail, absolute: true),
        ]);
    }

    public function create(): View
    {
        return view('templates.create', [
            'categoryTypes' => TemplateCategoryTypeEnum::cases(),
        ]);
    }

    public function store(StoreTemplateRequest $request): JsonResponse
    {
        $template = $this->templateService->create(TemplateWriteDTO::fromValidated($request->validated()));

        return response()->json([
            'success' => true,
            'data'    => new TemplateResource($template),
            'message' => 'Template created successfully',
        ], 201);
    }

    public function edit(Template $template): View
    {
        return view('templates.edit', [
            'template'      => $template,
            'categoryTypes' => TemplateCategoryTypeEnum::cases(),
            'thumbnailUrl'  => $this->posterService->resolveThumbnailUrl($template->thumbnail, absolute: true),
        ]);
    }

    public function update(UpdateTemplateRequest $request, Template $template): JsonResponse
    {
        $updated = $this->templateService->update($template, TemplateWriteDTO::fromValidated($request->validated()));

        return response()->json([
            'success' => true,
            'data'    => new TemplateResource($updated),
            'message' => 'Template updated successfully',
        ]);
    }

    public function destroy(Template $template): JsonResponse
    {
        $this->templateService->delete($template);

        return response()->json([
            'success' => true,
            'message' => 'Template deleted successfully',
        ]);
    }

    public function datatable(): JsonResponse
    {
        $templates = Template::orderBy('updated_at', 'desc')->get();
        $backgrounds = $this->posterService->listAvailableBackgrounds();

        $data = $templates->map(fn (Template $t): array => [
            'id'            => $t->id,
            'name'          => $t->name,
            'category_type' => $t->category_type?->value ?? $t->category_type,
            'thumbnail'     => $this->posterService->resolveThumbnailUrl($t->thumbnail, $backgrounds, absolute: true),
            'width'         => $t->width,
            'height'        => $t->height,
            'layers_count'  => $t->layers_count,
            'created_at'    => $t->created_at?->toIso8601String(),
            'actions'       => $t->id,
        ]);

        return response()->json(['data' => $data]);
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
