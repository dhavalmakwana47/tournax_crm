<?php

declare(strict_types=1);

namespace App\Services;

use App\Enums\TemplateCategoryTypeEnum;
use App\Models\Template;
use App\Repositories\Contracts\TemplateRepositoryInterface;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Str;

final readonly class OrganizerTemplateService
{
    public function __construct(
        private TemplateRepositoryInterface $repository,
    ) {}

    /**
     * @return array{
     *     templates: list<array<string, mixed>>,
     *     backgrounds: list<array{name: string, url: string}>
     * }
     */
    public function getPosterPayload(?string $categoryType = null): array
    {
        $category = ($categoryType !== null && $categoryType !== 'all')
            ? TemplateCategoryTypeEnum::tryFrom($categoryType)
            : null;

        $backgrounds = $this->listAvailableBackgrounds();

        $templates = $this->repository->listByCategory($category)
            ->map(function (Template $t) use ($backgrounds): array {
                $jsonData = $this->normalizeAssetUrls($t->json_data ?? [], $backgrounds);
                $catValue = $t->category_type instanceof TemplateCategoryTypeEnum
                    ? $t->category_type->value
                    : (string) $t->category_type;

                return [
                    'id'            => $t->id,
                    'name'          => $t->name,
                    'category_type' => $catValue,
                    'thumbnail'     => $this->resolveThumbnailUrl($t->thumbnail, $backgrounds),
                    'width'         => (int) ($t->width ?: ($jsonData['canvasSpec']['width'] ?? 1080)),
                    'height'        => (int) ($t->height ?: ($jsonData['canvasSpec']['height'] ?? 1080)),
                    'layers_count'  => (int) $t->layers_count,
                    'json_data'     => $jsonData,
                ];
            })
            ->values()
            ->all();

        return [
            'templates'   => $templates,
            'backgrounds' => $backgrounds,
        ];
    }

    /**
     * @return list<array{name: string, url: string}>
     */
    public function listAvailableBackgrounds(): array
    {
        $dir = public_path('template_assets/slot_list_background');
        if (! File::isDirectory($dir)) {
            return [];
        }

        $items = [];
        foreach (File::files($dir) as $file) {
            $ext = strtolower($file->getExtension());
            if (! in_array($ext, ['png', 'jpg', 'jpeg', 'webp'], true)) {
                continue;
            }

            $filename = $file->getFilename();
            $label    = Str::of($file->getFilenameWithoutExtension())
                ->replaceMatches('/_\d{10,}$/', '')
                ->replace(['_', '-'], ' ')
                ->title()
                ->toString();

            $items[] = [
                'name' => $label,
                'url'  => "/template_assets/slot_list_background/{$filename}",
            ];
        }

        usort($items, static fn (array $a, array $b): int => strcmp($a['name'], $b['name']));

        return $items;
    }

    /**
     * @param array<string, mixed> $jsonData
     * @return array<string, mixed>
     */
    public function normalizeJsonData(array $jsonData, bool $absolute = false): array
    {
        return $this->normalizeAssetUrls($jsonData, $this->listAvailableBackgrounds(), $absolute);
    }

    public function resolveThumbnailUrl(?string $thumbnail, ?array $backgrounds = null, bool $absolute = false): ?string
    {
        if ($thumbnail === null || trim($thumbnail) === '') {
            return null;
        }

        $trimmed = trim($thumbnail);
        $bgList = $backgrounds ?? $this->listAvailableBackgrounds();

        if (str_contains($trimmed, '/template_assets/')) {
            return $this->resolveAssetUrl($trimmed, $bgList, $absolute);
        }

        if (str_starts_with($trimmed, 'http://') || str_starts_with($trimmed, 'https://')) {
            return $trimmed;
        }

        if (str_starts_with($trimmed, '/')) {
            return $absolute ? url($trimmed) : $trimmed;
        }

        return url('storage/' . ltrim($trimmed, '/'));
    }

    /**
     * Repair missing background asset references cleanly when a matching local asset exists.
     *
     * @param array<string, mixed> $jsonData
     * @param list<array{name: string, url: string}> $backgrounds
     * @return array<string, mixed>
     */
    private function normalizeAssetUrls(array $jsonData, array $backgrounds, bool $absolute = false): array
    {
        if (
            isset($jsonData['canvasSpec']['backgroundImageUrl'])
            && is_string($jsonData['canvasSpec']['backgroundImageUrl'])
        ) {
            $jsonData['canvasSpec']['backgroundImageUrl'] = $this->resolveAssetUrl(
                $jsonData['canvasSpec']['backgroundImageUrl'],
                $backgrounds,
                $absolute,
            );
        }

        if (! isset($jsonData['layers']) || ! is_array($jsonData['layers'])) {
            return $jsonData;
        }

        foreach ($jsonData['layers'] as &$layer) {
            if (! is_array($layer) || empty($layer['assetUrl']) || ! is_string($layer['assetUrl'])) {
                continue;
            }

            $layer['assetUrl'] = $this->resolveAssetUrl($layer['assetUrl'], $backgrounds, $absolute);
        }
        unset($layer);

        return $jsonData;
    }

    /**
     * @param list<array{name: string, url: string}> $backgrounds
     */
    private function resolveAssetUrl(string $url, array $backgrounds, bool $absolute = false): string
    {
        if (! str_contains($url, '/template_assets/')) {
            return $url;
        }

        $relative = ltrim(Str::after($url, '/template_assets/'), '/');
        if (File::exists(public_path("template_assets/{$relative}"))) {
            $path = "/template_assets/{$relative}";

            return $absolute ? url($path) : $path;
        }

        $filename = basename($relative);
        if (str_contains($filename, '_ui_') && File::exists(public_path("template_assets/ui/{$filename}"))) {
            $path = "/template_assets/ui/{$filename}";

            return $absolute ? url($path) : $path;
        }

        $matched = $this->findMatchingBackground($relative, $backgrounds);
        if ($matched !== null) {
            return $absolute ? url($matched) : $matched;
        }

        return $url;
    }

    /**
     * @param list<array{name: string, url: string}> $backgrounds
     */
    private function findMatchingBackground(string $missingRelative, array $backgrounds): ?string
    {
        $needle = strtolower(Str::beforeLast(basename($missingRelative), '.'));
        $tokens = array_filter(explode('_', $needle), static fn (string $tok): bool => strlen($tok) >= 4 && $tok !== 'bgmi');

        foreach ($backgrounds as $bg) {
            $bgLower = strtolower(basename($bg['url']));
            if (count($tokens) === 0) {
                continue;
            }
            $matchesAll = true;
            foreach ($tokens as $tok) {
                if (! str_contains($bgLower, $tok)) {
                    $matchesAll = false;
                    break;
                }
            }
            if ($matchesAll) {
                return $bg['url'];
            }
        }

        return null;
    }
}
