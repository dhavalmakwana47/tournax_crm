<?php

declare(strict_types=1);

namespace App\Repositories\Eloquent;

use App\Models\AppSetting;
use App\Repositories\Contracts\AppSettingRepositoryInterface;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;
use PDOException;

class AppSettingRepository implements AppSettingRepositoryInterface
{
    private const CACHE_TTL_SECONDS = 300;

    public function getValue(string $key, ?string $default = null): ?string
    {
        try {
            $value = Cache::remember(
                $this->cacheKey($key),
                self::CACHE_TTL_SECONDS,
                static fn (): ?string => AppSetting::query()->where('key', $key)->value('value'),
            );

            return $value ?? $default;
        } catch (QueryException|PDOException $exception) {
            Log::warning('Failed reading app setting; using default.', [
                'key'   => $key,
                'error' => $exception->getMessage(),
            ]);

            return $default;
        }
    }

    public function setValue(string $key, ?string $value, ?int $updatedBy = null): AppSetting
    {
        $setting = AppSetting::query()->updateOrCreate(
            ['key' => $key],
            [
                'value'      => $value,
                'updated_by' => $updatedBy,
            ],
        );

        Cache::forget($this->cacheKey($key));

        return $setting;
    }

    private function cacheKey(string $key): string
    {
        return "app_setting:{$key}";
    }
}

