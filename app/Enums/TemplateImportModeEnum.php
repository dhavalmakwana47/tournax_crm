<?php

declare(strict_types=1);

namespace App\Enums;

enum TemplateImportModeEnum: string
{
    case CreateCopy = 'create_copy';
    case Skip = 'skip';
    case Overwrite = 'overwrite';
}

