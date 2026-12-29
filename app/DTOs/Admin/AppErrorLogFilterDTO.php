<?php

declare(strict_types=1);

namespace App\DTOs\Admin;

final readonly class AppErrorLogFilterDTO
{
    public function __construct(
        public ?string $platform = null,
        public ?string $appVersion = null,
        public ?string $dateFrom = null,
        public ?string $dateTo = null,
    ) {}

    /**
     * @param array<string, mixed> $data
     */
    public static function fromArray(array $data): self
    {
        return new self(
            platform:   self::cleanString($data['platform'] ?? null),
            appVersion: self::cleanString($data['app_version'] ?? null),
            dateFrom:   self::cleanString($data['date_from'] ?? null),
            dateTo:     self::cleanString($data['date_to'] ?? null),
        );
    }

    public function hasFilters(): bool
    {
        return $this->platform !== null
            || $this->appVersion !== null
            || $this->dateFrom !== null
            || $this->dateTo !== null;
    }

    private static function cleanString(mixed $value): ?string
    {
        if (! is_string($value)) {
            return null;
        }

        $trimmed = trim($value);

        return $trimmed !== '' ? $trimmed : null;
    }
}

