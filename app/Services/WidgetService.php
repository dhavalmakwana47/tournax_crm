<?php

namespace App\Services;

use App\Models\WidgetCategory;
use App\Models\WidgetTemplate;
use App\Models\WidgetType;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\Cache;

class WidgetService
{
    /**
     * Get active widget types.
     */
    public function getActiveTypes(): Collection
    {
        return Cache::remember('widget_types:active', 86400, function () {
            return WidgetType::where('is_active', true)->get();
        });
    }

    /**
     * Get active widget categories.
     */
    public function getCategories(): Collection
    {
        return Cache::remember('widget_categories:all', 86400, function () {
            return WidgetCategory::orderBy('sort_order', 'asc')->get();
        });
    }

    /**
     * Get published templates filtered by type and optional category.
     */
    public function getTemplates(?string $typeSlug = null, ?string $categorySlug = null, bool $includePremium = true): Collection
    {
        $cacheKey = "widget_templates:type_{$typeSlug}:cat_{$categorySlug}:prem_" . ($includePremium ? '1' : '0');

        return Cache::remember($cacheKey, 3600, function () use ($typeSlug, $categorySlug, $includePremium) {
            $query = WidgetTemplate::with(['widgetType', 'category', 'assets'])
                ->where('status', 'published');

            if ($typeSlug) {
                $query->whereHas('widgetType', fn ($q) => $q->where('slug', $typeSlug));
            }

            if ($categorySlug) {
                $query->whereHas('category', fn ($q) => $q->where('slug', $categorySlug));
            }

            if (!$includePremium) {
                $query->where('is_premium', false);
            }

            return $query->get();
        });
    }

    /**
     * Find template by slug.
     */
    public function findTemplateBySlug(string $slug): ?WidgetTemplate
    {
        return WidgetTemplate::with(['widgetType', 'category', 'assets'])
            ->where('slug', $slug)
            ->where('status', 'published')
            ->first();
    }

    /**
     * Generate sync manifest comparing client cached versions against server database.
     */
    public function buildSyncManifest(array $clientVersions): array
    {
        $publishedTemplates = WidgetTemplate::with(['widgetType', 'assets'])
            ->where('status', 'published')
            ->get();

        $manifest = [
            'up_to_date' => [],
            'needs_update' => [],
            'deprecated' => [],
        ];

        foreach ($publishedTemplates as $template) {
            $clientHash = $clientVersions[$template->slug] ?? null;

            if ($clientHash === $template->checksum_sha256) {
                $manifest['up_to_date'][] = $template->slug;
            } else {
                $manifest['needs_update'][] = [
                    'slug' => $template->slug,
                    'version' => $template->version,
                    'checksum_sha256' => $template->checksum_sha256,
                ];
            }
        }

        return $manifest;
    }

    /**
     * Flush all widget cache keys.
     */
    public function clearCache(): void
    {
        Cache::forget('widget_types:active');
        Cache::forget('widget_categories:all');

        $typeSlugs = WidgetType::pluck('slug')->toArray();
        $categorySlugs = WidgetCategory::pluck('slug')->toArray();

        $typeSlugs[] = null;
        $categorySlugs[] = null;

        foreach ($typeSlugs as $t) {
            foreach ($categorySlugs as $c) {
                foreach (['0', '1'] as $p) {
                    Cache::forget("widget_templates:type_{$t}:cat_{$c}:prem_{$p}");
                }
            }
        }
    }
}
