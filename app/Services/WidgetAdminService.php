<?php

namespace App\Services;

use App\DTOs\WidgetTemplateDTO;
use App\Enums\TemplateStatusEnum;
use App\Models\WidgetAsset;
use App\Models\WidgetTemplate;
use App\Models\WidgetVersion;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Yajra\DataTables\DataTables;

class WidgetAdminService
{
    public function __construct(
        protected WidgetService $widgetService
    ) {}

    /**
     * Yajra DataTable query provider with comprehensive filters.
     */
    public function getDatatable(array $filters = [])
    {
        $query = WidgetTemplate::with(['widgetType', 'category', 'assets']);

        if (!empty($filters['type_id'])) {
            $query->where('widget_type_id', $filters['type_id']);
        }

        if (!empty($filters['category_id'])) {
            $query->where('widget_category_id', $filters['category_id']);
        }

        if (isset($filters['status']) && $filters['status'] !== '') {
            $query->where('status', $filters['status']);
        }

        if (isset($filters['is_premium']) && $filters['is_premium'] !== '') {
            $query->where('is_premium', filter_var($filters['is_premium'], FILTER_VALIDATE_BOOLEAN));
        }

        if (!empty($filters['version'])) {
            $query->where('version', 'like', "%{$filters['version']}%");
        }

        return DataTables::of($query)
            ->addColumn('checkbox', fn ($row) => '<input type="checkbox" class="widget-select-item form-check-input" value="' . $row->id . '">')
            ->addColumn('type_name', fn ($row) => $row->widgetType?->name ?? 'N/A')
            ->addColumn('category_name', fn ($row) => $row->category?->name ?? 'General')
            ->addColumn('assets_count', fn ($row) => $row->assets->count())
            ->addColumn('last_updated', fn ($row) => $row->updated_at?->format('M d, Y H:i'))
            ->rawColumns(['checkbox', 'actions', 'status', 'is_premium'])
            ->make(true);
    }

    /**
     * Store new widget template and process asset uploads.
     */
    public function create(WidgetTemplateDTO $dto): WidgetTemplate
    {
        $template = WidgetTemplate::create([
            'widget_type_id' => $dto->widgetTypeId,
            'widget_category_id' => $dto->widgetCategoryId,
            'name' => $dto->name,
            'slug' => Str::slug($dto->slug),
            'description' => $dto->description,
            'version' => $dto->version,
            'is_premium' => $dto->isPremium,
            'min_app_version' => $dto->minAppVersion,
            'status' => $dto->status,
            'is_default' => $dto->isDefault,
            'colors_config' => $dto->colorsConfig,
            'layout_config' => $dto->layoutConfig,
            'typography_config' => $dto->typographyConfig,
            'animations_config' => $dto->animationsConfig,
        ]);

        // Process Preview Thumbnail Upload
        if ($dto->previewThumbnail instanceof UploadedFile) {
            $this->storeAsset($template, 'preview_thumbnail', $dto->previewThumbnail);
        }

        // Process Additional Multi-Assets
        if (!empty($dto->assets)) {
            foreach ($dto->assets as $assetItem) {
                if (isset($assetItem['file']) && $assetItem['file'] instanceof UploadedFile) {
                    $key = $assetItem['key'] ?? 'asset_' . time();
                    $this->storeAsset($template, $key, $assetItem['file']);
                }
            }
        }

        // Compute initial SHA256 checksum
        $template->updateChecksum();

        // Create version history snapshot
        $this->recordVersionSnapshot($template, 'Initial publication');

        $this->clearCache();

        return $template;
    }

    /**
     * Update existing widget template.
     */
    public function update(int $id, WidgetTemplateDTO $dto): WidgetTemplate
    {
        $template = WidgetTemplate::findOrFail($id);

        $template->update([
            'widget_type_id' => $dto->widgetTypeId,
            'widget_category_id' => $dto->widgetCategoryId,
            'name' => $dto->name,
            'slug' => Str::slug($dto->slug),
            'description' => $dto->description,
            'version' => $dto->version,
            'is_premium' => $dto->isPremium,
            'min_app_version' => $dto->minAppVersion,
            'status' => $dto->status,
            'is_default' => $dto->isDefault,
            'colors_config' => $dto->colorsConfig,
            'layout_config' => $dto->layoutConfig,
            'typography_config' => $dto->typographyConfig,
            'animations_config' => $dto->animationsConfig,
        ]);

        if ($dto->previewThumbnail instanceof UploadedFile) {
            $this->storeAsset($template, 'preview_thumbnail', $dto->previewThumbnail);
        }

        if (!empty($dto->assets)) {
            foreach ($dto->assets as $assetItem) {
                if (isset($assetItem['file']) && $assetItem['file'] instanceof UploadedFile) {
                    $key = $assetItem['key'] ?? 'asset_' . time();
                    $this->storeAsset($template, $key, $assetItem['file']);
                }
            }
        }

        $template->updateChecksum();
        $this->recordVersionSnapshot($template, 'Updated configuration to v' . $template->version);
        $this->clearCache();

        return $template;
    }

    /**
     * Duplicate a widget template.
     */
    public function duplicate(int $id): WidgetTemplate
    {
        $original = WidgetTemplate::with('assets')->findOrFail($id);

        $newSlug = $original->slug . '-copy-' . time();
        $clone = $original->replicate(['slug', 'checksum_sha256']);
        $clone->name = $original->name . ' (Copy)';
        $clone->slug = $newSlug;
        $clone->status = TemplateStatusEnum::DRAFT;
        $clone->save();

        // Copy assets
        foreach ($original->assets as $asset) {
            $oldPath = $asset->file_path;
            $newPath = 'widget_assets/' . $clone->widgetType->slug . '/' . $newSlug . '/' . $asset->file_name;

            if (Storage::disk('public')->exists($oldPath)) {
                Storage::disk('public')->copy($oldPath, $newPath);
            }

            WidgetAsset::create([
                'widget_template_id' => $clone->id,
                'asset_key' => $asset->asset_key,
                'file_name' => $asset->file_name,
                'file_path' => $newPath,
                'mime_type' => $asset->mime_type,
                'file_size' => $asset->file_size,
                'hash_sha256' => $asset->hash_sha256,
                'storage_disk' => 'public',
            ]);
        }

        $clone->updateChecksum();
        $this->recordVersionSnapshot($clone, 'Cloned from ' . $original->name);
        $this->clearCache();

        return $clone;
    }

    /**
     * Store single file asset.
     */
    public function storeAsset(WidgetTemplate $template, string $key, UploadedFile $file): WidgetAsset
    {
        $typeSlug = $template->widgetType?->slug ?? 'general';
        $directory = 'widget_assets/' . $typeSlug . '/' . $template->slug;
        $filename = time() . '_' . Str::slug(pathinfo($file->getClientOriginalName(), PATHINFO_FILENAME)) . '.' . $file->getClientOriginalExtension();

        $path = $file->storeAs($directory, $filename, 'public');
        $sha256 = hash_file('sha256', $file->getRealPath());

        // Remove existing key asset if present
        WidgetAsset::where('widget_template_id', $template->id)
            ->where('asset_key', $key)
            ->delete();

        return WidgetAsset::create([
            'widget_template_id' => $template->id,
            'asset_key' => $key,
            'file_name' => $filename,
            'file_path' => $path,
            'mime_type' => $file->getClientMimeType() ?? 'image/png',
            'file_size' => $file->getSize(),
            'hash_sha256' => $sha256,
            'storage_disk' => 'public',
        ]);
    }

    /**
     * Delete an asset.
     */
    public function deleteAsset(int $assetId): bool
    {
        $asset = WidgetAsset::findOrFail($assetId);
        if (Storage::disk($asset->storage_disk ?? 'public')->exists($asset->file_path)) {
            Storage::disk($asset->storage_disk ?? 'public')->delete($asset->file_path);
        }

        $template = $asset->template;
        $asset->delete();

        if ($template) {
            $template->updateChecksum();
        }

        $this->clearCache();

        return true;
    }

    /**
     * Toggle publish state.
     */
    public function togglePublish(int $id): WidgetTemplate
    {
        $template = WidgetTemplate::findOrFail($id);
        $newStatus = $template->status === TemplateStatusEnum::PUBLISHED
            ? TemplateStatusEnum::DRAFT
            : TemplateStatusEnum::PUBLISHED;

        $template->update(['status' => $newStatus]);
        $this->clearCache();

        return $template;
    }

    /**
     * Bulk actions handler.
     */
    public function bulkAction(string $action, array $ids): int
    {
        $templates = WidgetTemplate::whereIn('id', $ids);

        $affected = match ($action) {
            'publish' => $templates->update(['status' => TemplateStatusEnum::PUBLISHED]),
            'archive' => $templates->update(['status' => TemplateStatusEnum::ARCHIVED]),
            'delete' => $templates->delete(),
            default => 0,
        };

        $this->clearCache();

        return $affected;
    }

    /**
     * Record version snapshot audit trail.
     */
    private function recordVersionSnapshot(WidgetTemplate $template, string $changelog): WidgetVersion
    {
        return WidgetVersion::create([
            'widget_template_id' => $template->id,
            'version' => $template->version,
            'snapshot_json' => [
                'name' => $template->name,
                'colors' => $template->colors_config,
                'layout' => $template->layout_config,
                'typography' => $template->typography_config,
                'checksum' => $template->checksum_sha256,
            ],
            'changelog' => $changelog,
            'created_by' => auth()->id(),
        ]);
    }

    private function clearCache(): void
    {
        $this->widgetService->clearCache();
    }
}
