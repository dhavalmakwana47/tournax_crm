<?php

declare(strict_types=1);

namespace App\Services;

use App\DTO\TemplateImportDTO;
use App\DTO\TemplateImportResultDTO;
use App\Enums\TemplateCategoryTypeEnum;
use App\Enums\TemplateImportModeEnum;
use App\Exceptions\TemplateImportException;
use App\Models\Template;
use App\Repositories\Contracts\TemplateRepositoryInterface;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use JsonException;

final readonly class AdminTemplateTransferService
{
    private const SCHEMA_VERSION = 1;
    private const DEFAULT_DIMENSION = 1080;
    private const MIN_DIMENSION = 100;
    private const MAX_DIMENSION = 8000;
    private const MAX_NAME_LENGTH = 255;

    public function __construct(
        private TemplateRepositoryInterface $repository,
    ) {}

    /**
     * @return array{filename: string, payload: array<string, mixed>}
     */
    public function exportOne(Template $template): array
    {
        $slug = Str::slug($template->name) ?: "template-{$template->id}";

        return [
            'filename' => "template-{$slug}.json",
            'payload'  => $this->buildEnvelope(collect([$template])),
        ];
    }

    /**
     * @param list<int> $ids
     * @return array{filename: string, payload: array<string, mixed>}
     */
    public function exportMany(?TemplateCategoryTypeEnum $category = null, array $ids = []): array
    {
        $templates = $this->repository->listForExport($category, $ids);
        $scope = $ids !== []
            ? 'selected'
            : ($category?->value ?? 'all');
        $stamp = now()->format('Ymd-His');

        return [
            'filename' => "templates-{$scope}-{$stamp}.json",
            'payload'  => $this->buildEnvelope($templates),
        ];
    }

    public function import(TemplateImportDTO $dto): TemplateImportResultDTO
    {
        $items = $this->extractRawItems($dto->rawJson);
        if ($items === []) {
            throw new TemplateImportException('No template definitions found in the uploaded JSON.');
        }

        return DB::transaction(fn (): TemplateImportResultDTO => $this->persistItems($items, $dto));
    }

    /**
     * @param Collection<int, Template> $templates
     * @return array<string, mixed>
     */
    private function buildEnvelope(Collection $templates): array
    {
        return [
            'schema_version' => self::SCHEMA_VERSION,
            'exported_at'    => now()->toIso8601String(),
            'templates'      => $templates->map(fn (Template $t): array => $this->serializeTemplate($t))->values()->all(),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function serializeTemplate(Template $template): array
    {
        $category = $template->category_type instanceof TemplateCategoryTypeEnum
            ? $template->category_type->value
            : (string) $template->category_type;

        $jsonData = is_array($template->json_data) ? $template->json_data : [];
        $layersCount = $template->layers_count ?: count($jsonData['layers'] ?? []);

        return [
            'name'          => $template->name,
            'category_type' => $category,
            'width'         => (int) ($template->width ?: self::DEFAULT_DIMENSION),
            'height'        => (int) ($template->height ?: self::DEFAULT_DIMENSION),
            'layers_count'  => (int) $layersCount,
            'json_data'     => $jsonData,
        ];
    }

    /**
     * @return list<array<string, mixed>>
     */
    private function extractRawItems(string $rawJson): array
    {
        $trimmed = trim($rawJson);
        if ($trimmed === '') {
            throw new TemplateImportException('The JSON input is empty.');
        }

        try {
            $decoded = json_decode($trimmed, true, 512, JSON_THROW_ON_ERROR);
        } catch (JsonException $e) {
            throw new TemplateImportException('Invalid JSON syntax: ' . $e->getMessage(), 0, $e);
        }

        if (! is_array($decoded)) {
            throw new TemplateImportException('Expected a JSON object or array of templates.');
        }

        if (isset($decoded['templates']) && is_array($decoded['templates'])) {
            return array_values(array_filter($decoded['templates'], 'is_array'));
        }

        if (array_is_list($decoded)) {
            return array_values(array_filter($decoded, 'is_array'));
        }

        if (isset($decoded['json_data']) || isset($decoded['layers'])) {
            return [$decoded];
        }

        throw new TemplateImportException('Unrecognized template JSON structure. Expected an exported bundle, a template object, or canvas JSON with layers.');
    }

    /**
     * @param list<array<string, mixed>> $items
     */
    private function persistItems(array $items, TemplateImportDTO $dto): TemplateImportResultDTO
    {
        $created = 0;
        $updated = 0;
        $skipped = 0;
        $failed = 0;
        $errors = [];

        foreach ($items as $idx => $item) {
            $position = $idx + 1;
            try {
                $normalized = $this->normalizeItem($item, $dto);
                $outcome = $this->upsertItem($normalized, $dto->mode);
                if ($outcome === 'created') {
                    $created++;
                } elseif ($outcome === 'updated') {
                    $updated++;
                } else {
                    $skipped++;
                }
            } catch (TemplateImportException $e) {
                $failed++;
                $errors[] = "Item #{$position}: {$e->getMessage()}";
            }
        }

        return new TemplateImportResultDTO($created, $updated, $skipped, $failed, $errors);
    }

    /**
     * @param array<string, mixed> $item
     * @return array{name: string, category_type: string, width: int, height: int, layers_count: int, json_data: array<string, mixed>}
     */
    private function normalizeItem(array $item, TemplateImportDTO $dto): array
    {
        $jsonData = $this->extractJsonData($item);
        $name = $this->resolveName($item, $dto);
        $category = $this->resolveCategory($item, $dto);
        $width = $this->resolveDimension($item['width'] ?? ($jsonData['canvasSpec']['width'] ?? null));
        $height = $this->resolveDimension($item['height'] ?? ($jsonData['canvasSpec']['height'] ?? null));
        $layers = $jsonData['layers'] ?? null;

        if (! is_array($layers)) {
            throw new TemplateImportException('Missing or invalid "layers" array inside json_data.');
        }

        return [
            'name'          => $name,
            'category_type' => $category->value,
            'width'         => $width,
            'height'        => $height,
            'layers_count'  => isset($item['layers_count']) && is_numeric($item['layers_count'])
                ? max(0, (int) $item['layers_count'])
                : count($layers),
            'json_data'     => $jsonData,
        ];
    }

    /**
     * @param array<string, mixed> $item
     * @return array<string, mixed>
     */
    private function extractJsonData(array $item): array
    {
        if (isset($item['json_data']) && is_array($item['json_data'])) {
            return $item['json_data'];
        }

        if (isset($item['layers']) && is_array($item['layers'])) {
            return $item;
        }

        throw new TemplateImportException('Missing "json_data" object.');
    }

    /**
     * @param array<string, mixed> $item
     */
    private function resolveName(array $item, TemplateImportDTO $dto): string
    {
        $rawName = isset($item['name']) && is_string($item['name']) ? trim($item['name']) : '';
        if ($rawName === '') {
            $rawName = trim((string) ($dto->fallbackName ?? ''));
        }
        if ($rawName === '') {
            throw new TemplateImportException('Template name is required (provide it in JSON or in the Default Name field).');
        }

        return Str::limit($rawName, self::MAX_NAME_LENGTH, '');
    }

    /**
     * @param array<string, mixed> $item
     */
    private function resolveCategory(array $item, TemplateImportDTO $dto): TemplateCategoryTypeEnum
    {
        $raw = isset($item['category_type']) && is_string($item['category_type'])
            ? trim($item['category_type'])
            : '';

        if ($raw !== '') {
            $parsed = TemplateCategoryTypeEnum::tryFrom($raw);
            if ($parsed === null) {
                throw new TemplateImportException("Unsupported category_type \"{$raw}\".");
            }

            return $parsed;
        }

        if ($dto->fallbackCategory !== null) {
            return $dto->fallbackCategory;
        }

        throw new TemplateImportException('category_type is required (slot_list or leaderboard).');
    }

    private function resolveDimension(mixed $raw): int
    {
        if ($raw === null || $raw === '') {
            return self::DEFAULT_DIMENSION;
        }
        if (! is_numeric($raw)) {
            throw new TemplateImportException('Canvas dimensions must be numeric.');
        }

        $value = (int) round((float) $raw);
        if ($value < self::MIN_DIMENSION || $value > self::MAX_DIMENSION) {
            throw new TemplateImportException(
                'Canvas dimensions must be between ' . self::MIN_DIMENSION . ' and ' . self::MAX_DIMENSION . ' px.'
            );
        }

        return $value;
    }

    /**
     * @param array{name: string, category_type: string, width: int, height: int, layers_count: int, json_data: array<string, mixed>} $attributes
     */
    private function upsertItem(array $attributes, TemplateImportModeEnum $mode): string
    {
        $category = TemplateCategoryTypeEnum::from($attributes['category_type']);
        $existing = $this->repository->findByNameAndCategory($attributes['name'], $category);

        if ($existing === null) {
            $this->repository->create($attributes);

            return 'created';
        }

        if ($mode === TemplateImportModeEnum::Skip) {
            return 'skipped';
        }

        if ($mode === TemplateImportModeEnum::Overwrite) {
            $this->repository->update($existing, $attributes);

            return 'updated';
        }

        $attributes['name'] = $this->makeUniqueCopyName($attributes['name'], $category);
        $this->repository->create($attributes);

        return 'created';
    }

    private function makeUniqueCopyName(string $baseName, TemplateCategoryTypeEnum $category): string
    {
        $suffix = ' (Imported)';
        $candidate = Str::limit($baseName, self::MAX_NAME_LENGTH - strlen($suffix), '') . $suffix;
        $counter = 2;

        while ($this->repository->findByNameAndCategory($candidate, $category) !== null) {
            $numberedSuffix = " (Imported {$counter})";
            $candidate = Str::limit($baseName, self::MAX_NAME_LENGTH - strlen($numberedSuffix), '') . $numberedSuffix;
            $counter++;
        }

        return $candidate;
    }
}

