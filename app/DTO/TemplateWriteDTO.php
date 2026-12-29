<?php

declare(strict_types=1);

namespace App\DTO;

final readonly class TemplateWriteDTO
{
    /**
     * @param array<string, mixed>|null $jsonData
     */
    public function __construct(
        public ?string $name = null,
        public ?string $categoryType = null,
        public ?string $thumbnail = null,
        public bool $hasThumbnail = false,
        public ?int $width = null,
        public ?int $height = null,
        public ?int $layersCount = null,
        public ?array $jsonData = null,
    ) {}

    /**
     * @param array<string, mixed> $validated
     */
    public static function fromValidated(array $validated): self
    {
        $rawJson = $validated['json_data'] ?? null;
        if (is_string($rawJson)) {
            $decoded = json_decode($rawJson, true);
            $rawJson = is_array($decoded) ? $decoded : null;
        }

        $thumbnail = $validated['thumbnail'] ?? null;

        return new self(
            name: isset($validated['name']) && is_string($validated['name']) ? trim($validated['name']) : null,
            categoryType: isset($validated['category_type']) && is_string($validated['category_type']) ? trim($validated['category_type']) : null,
            thumbnail: is_string($thumbnail) && trim($thumbnail) !== '' ? trim($thumbnail) : null,
            hasThumbnail: array_key_exists('thumbnail', $validated),
            width: isset($validated['width']) && is_numeric($validated['width']) ? (int) $validated['width'] : null,
            height: isset($validated['height']) && is_numeric($validated['height']) ? (int) $validated['height'] : null,
            layersCount: isset($validated['layers_count']) && is_numeric($validated['layers_count']) ? (int) $validated['layers_count'] : null,
            jsonData: is_array($rawJson) ? $rawJson : null,
        );
    }
}

