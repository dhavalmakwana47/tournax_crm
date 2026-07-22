<?php

namespace App\DTOs;

use App\Enums\TemplateStatusEnum;

readonly class WidgetTemplateDTO
{
    public function __construct(
        public int $widgetTypeId,
        public ?int $widgetCategoryId,
        public string $name,
        public string $slug,
        public ?string $description,
        public string $version,
        public bool $isPremium,
        public string $minAppVersion,
        public TemplateStatusEnum $status,
        public bool $isDefault,
        public ?array $colorsConfig,
        public ?array $layoutConfig,
        public ?array $typographyConfig,
        public ?array $animationsConfig,
        public mixed $previewThumbnail = null,
        public array $assets = [],
    ) {}

    public static function fromRequest(array $data): self
    {
        $status = isset($data['status'])
            ? TemplateStatusEnum::from($data['status'])
            : TemplateStatusEnum::PUBLISHED;

        return new self(
            widgetTypeId: (int) $data['widget_type_id'],
            widgetCategoryId: isset($data['widget_category_id']) && $data['widget_category_id'] ? (int) $data['widget_category_id'] : null,
            name: (string) $data['name'],
            slug: (string) $data['slug'],
            description: $data['description'] ?? null,
            version: $data['version'] ?? '1.0.0',
            isPremium: isset($data['is_premium']) && (bool) $data['is_premium'],
            minAppVersion: $data['min_app_version'] ?? '1.0.0',
            status: $status,
            isDefault: isset($data['is_default']) && (bool) $data['is_default'],
            colorsConfig: is_string($data['colors_config'] ?? null)
                ? json_decode($data['colors_config'], true)
                : ($data['colors_config'] ?? null),
            layoutConfig: is_string($data['layout_config'] ?? null)
                ? json_decode($data['layout_config'], true)
                : ($data['layout_config'] ?? null),
            typographyConfig: is_string($data['typography_config'] ?? null)
                ? json_decode($data['typography_config'], true)
                : ($data['typography_config'] ?? null),
            animationsConfig: is_string($data['animations_config'] ?? null)
                ? json_decode($data['animations_config'], true)
                : ($data['animations_config'] ?? null),
            previewThumbnail: $data['preview_thumbnail'] ?? null,
            assets: $data['assets'] ?? [],
        );
    }
}
