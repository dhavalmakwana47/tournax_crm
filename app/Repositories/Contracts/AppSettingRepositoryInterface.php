<?php

declare(strict_types=1);

namespace App\Repositories\Contracts;

use App\Models\AppSetting;

interface AppSettingRepositoryInterface
{
    public function getValue(string $key, ?string $default = null): ?string;

    public function setValue(string $key, ?string $value, ?int $updatedBy = null): AppSetting;
}

