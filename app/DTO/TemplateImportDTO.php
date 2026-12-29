<?php

declare(strict_types=1);

namespace App\DTO;

use App\Enums\TemplateCategoryTypeEnum;
use App\Enums\TemplateImportModeEnum;

final readonly class TemplateImportDTO
{
    public function __construct(
        public string $rawJson,
        public TemplateImportModeEnum $mode = TemplateImportModeEnum::CreateCopy,
        public ?string $fallbackName = null,
        public ?TemplateCategoryTypeEnum $fallbackCategory = null,
    ) {}
}

