<?php

declare(strict_types=1);

namespace App\Services;

use App\DTO\TemplateWriteDTO;
use App\Enums\TemplateCategoryTypeEnum;
use App\Models\Template;
use App\Repositories\Contracts\TemplateRepositoryInterface;

final readonly class AdminTemplateService
{
    private const DEFAULT_WIDTH = 1080;
    private const DEFAULT_HEIGHT = 1080;

    public function __construct(
        private TemplateRepositoryInterface $repository,
    ) {}

    public function create(TemplateWriteDTO $dto): Template
    {
        $jsonData = $dto->jsonData ?? [];
        $category = $dto->categoryType
            ?? ($jsonData['category_type'] ?? ($jsonData['categoryType'] ?? TemplateCategoryTypeEnum::SLOT_LIST->value));

        $width = $dto->width ?? (int) ($jsonData['canvasSpec']['width'] ?? self::DEFAULT_WIDTH);
        $height = $dto->height ?? (int) ($jsonData['canvasSpec']['height'] ?? self::DEFAULT_HEIGHT);
        $layersCount = $dto->layersCount ?? count($jsonData['layers'] ?? []);

        return $this->repository->create([
            'name'          => (string) $dto->name,
            'category_type' => $category,
            'thumbnail'     => $dto->thumbnail,
            'width'         => max(1, $width),
            'height'        => max(1, $height),
            'layers_count'  => max(0, $layersCount),
            'json_data'     => $jsonData,
        ]);
    }

    public function update(Template $template, TemplateWriteDTO $dto): Template
    {
        $attributes = [];

        if ($dto->name !== null) {
            $attributes['name'] = $dto->name;
        }
        if ($dto->categoryType !== null && $dto->categoryType !== '') {
            $attributes['category_type'] = $dto->categoryType;
        }
        if ($dto->hasThumbnail) {
            $attributes['thumbnail'] = $dto->thumbnail;
        }
        if ($dto->jsonData !== null) {
            $attributes['json_data'] = $dto->jsonData;
            $attributes['layers_count'] = $dto->layersCount ?? count($dto->jsonData['layers'] ?? []);
            if ($dto->width === null && isset($dto->jsonData['canvasSpec']['width'])) {
                $attributes['width'] = max(1, (int) $dto->jsonData['canvasSpec']['width']);
            }
            if ($dto->height === null && isset($dto->jsonData['canvasSpec']['height'])) {
                $attributes['height'] = max(1, (int) $dto->jsonData['canvasSpec']['height']);
            }
        }
        if ($dto->width !== null) {
            $attributes['width'] = max(1, $dto->width);
        }
        if ($dto->height !== null) {
            $attributes['height'] = max(1, $dto->height);
        }
        if ($dto->layersCount !== null) {
            $attributes['layers_count'] = max(0, $dto->layersCount);
        }

        return $this->repository->update($template, $attributes);
    }

    public function delete(Template $template): bool
    {
        return $this->repository->delete($template);
    }
}

