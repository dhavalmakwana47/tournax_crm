<?php

namespace App\Http\Controllers;

use App\DTOs\WidgetTemplateDTO;
use App\Http\Requests\Widget\StoreWidgetTemplateRequest;
use App\Http\Requests\Widget\UpdateWidgetTemplateRequest;
use App\Models\WidgetCategory;
use App\Models\WidgetTemplate;
use App\Models\WidgetType;
use App\Services\WidgetAdminService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class WidgetAdminController extends Controller
{
    public function __construct(
        protected WidgetAdminService $adminService
    ) {}

    public function index(): View
    {
        return view('widgets.index', [
            'types' => WidgetType::where('is_active', true)->get(),
            'categories' => WidgetCategory::orderBy('sort_order', 'asc')->get(),
        ]);
    }

    public function datatable(Request $request): JsonResponse
    {
        return $this->adminService->getDatatable($request->all());
    }

    public function create(): View
    {
        return view('widgets.create', [
            'types' => WidgetType::where('is_active', true)->get(),
            'categories' => WidgetCategory::orderBy('sort_order', 'asc')->get(),
        ]);
    }

    public function store(StoreWidgetTemplateRequest $request): RedirectResponse
    {
        $dto = WidgetTemplateDTO::fromRequest($request->validated());
        $template = $this->adminService->create($dto);

        return redirect()->route('admin.widgets.index')
            ->with('success', "Widget template '{$template->name}' created successfully!");
    }

    public function show(int $id): View
    {
        $template = WidgetTemplate::with(['widgetType', 'category', 'assets', 'versions.creator'])->findOrFail($id);

        return view('widgets.show', [
            'template' => $template,
        ]);
    }

    public function edit(int $id): View
    {
        $template = WidgetTemplate::with(['widgetType', 'category', 'assets'])->findOrFail($id);

        return view('widgets.edit', [
            'template' => $template,
            'types' => WidgetType::where('is_active', true)->get(),
            'categories' => WidgetCategory::orderBy('sort_order', 'asc')->get(),
        ]);
    }

    public function update(UpdateWidgetTemplateRequest $request, int $id): RedirectResponse
    {
        $dto = WidgetTemplateDTO::fromRequest($request->validated());
        $template = $this->adminService->update($id, $dto);

        return redirect()->route('admin.widgets.index')
            ->with('success', "Widget template '{$template->name}' updated successfully!");
    }

    public function destroy(int $id): JsonResponse
    {
        $template = WidgetTemplate::findOrFail($id);
        $template->delete();

        return response()->json([
            'success' => true,
            'message' => 'Widget template deleted successfully.',
        ]);
    }

    public function duplicate(int $id): RedirectResponse
    {
        $clone = $this->adminService->duplicate($id);

        return redirect()->route('admin.widgets.edit', $clone->id)
            ->with('success', "Template duplicated as '{$clone->name}'. You can now edit its configuration.");
    }

    public function publish(int $id): JsonResponse
    {
        $template = $this->adminService->togglePublish($id);

        return response()->json([
            'success' => true,
            'message' => "Template status updated to {$template->status->value}.",
            'status' => $template->status->value,
        ]);
    }

    public function deleteAsset(int $assetId): JsonResponse
    {
        $this->adminService->deleteAsset($assetId);

        return response()->json([
            'success' => true,
            'message' => 'Asset deleted successfully.',
        ]);
    }

    public function bulkAction(Request $request): JsonResponse
    {
        $request->validate([
            'action' => 'required|string|in:publish,archive,delete',
            'ids' => 'required|array',
            'ids.*' => 'integer|exists:widget_templates,id',
        ]);

        $count = $this->adminService->bulkAction($request->action, $request->ids);

        return response()->json([
            'success' => true,
            'message' => "Bulk {$request->action} executed on {$count} template(s).",
        ]);
    }
}
