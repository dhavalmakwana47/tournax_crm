<?php

declare(strict_types=1);

namespace App\Services\Tournament;

final class TournamentCopilotValueNormalizer
{
    /**
     * @param  class-string<\BackedEnum>  $enum
     */
    public function enumOr(mixed $value, string $enum, string $fallback): string
    {
        if (! is_string($value)) {
            return $fallback;
        }

        return $enum::tryFrom($value)?->value ?? $fallback;
    }

    public function boolean(mixed $value): bool
    {
        if (is_bool($value)) {
            return $value;
        }

        $parsed = filter_var($value, FILTER_VALIDATE_BOOLEAN, FILTER_NULL_ON_FAILURE);

        return $parsed ?? false;
    }

    public function boundedInt(mixed $value, int $min, int $max): int
    {
        $number = is_numeric($value) ? (int) $value : $min;

        return max($min, min($max, $number));
    }

    public function clip(mixed $value, int $max, string $fallback): string
    {
        $text = trim(is_scalar($value) ? (string) $value : '');
        if ($text === '') {
            return $fallback;
        }

        return mb_substr($text, 0, $max);
    }

    public function limit(string $key): int
    {
        return (int) config('tournament_copilot.limits.'.$key, 1);
    }
}
