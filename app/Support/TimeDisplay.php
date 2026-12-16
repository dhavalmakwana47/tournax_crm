<?php

declare(strict_types=1);

namespace App\Support;

use Carbon\CarbonInterface;
use DateTimeInterface;

/**
 * Shared 12-hour (AM/PM) display formatting for player + organizer portals.
 */
final class TimeDisplay
{
    public const TIME = 'g:i A';

    public const DATE_TIME = 'M d, Y · g:i A';

    public const DATE_TIME_SHORT = 'M d · g:i A';

    public const DATE_TIME_COMPACT = 'M d, Y g:i A';

    public static function time(null|DateTimeInterface|string $value): ?string
    {
        $dt = self::parse($value);

        return $dt?->format(self::TIME);
    }

    public static function dateTime(null|DateTimeInterface|string $value): ?string
    {
        $dt = self::parse($value);

        return $dt?->format(self::DATE_TIME);
    }

    public static function dateTimeShort(null|DateTimeInterface|string $value): ?string
    {
        $dt = self::parse($value);

        return $dt?->format(self::DATE_TIME_SHORT);
    }

    public static function dateTimeCompact(null|DateTimeInterface|string $value): ?string
    {
        $dt = self::parse($value);

        return $dt?->format(self::DATE_TIME_COMPACT);
    }

    /**
     * Format a clock string like "13:00" / "13:00:00" as "1:00 PM".
     */
    public static function clock(null|string $value): ?string
    {
        if ($value === null) {
            return null;
        }

        $trimmed = trim($value);
        if ($trimmed === '') {
            return null;
        }

        if (preg_match('/^(\d{1,2}):(\d{2})(?::\d{2})?$/', $trimmed, $m) !== 1) {
            return $trimmed;
        }

        $hour = (int) $m[1];
        $minute = $m[2];
        if ($hour < 0 || $hour > 23) {
            return $trimmed;
        }

        $suffix = $hour >= 12 ? 'PM' : 'AM';
        $hour12 = $hour % 12;
        if ($hour12 === 0) {
            $hour12 = 12;
        }

        return sprintf('%d:%s %s', $hour12, $minute, $suffix);
    }

    private static function parse(null|DateTimeInterface|string $value): ?CarbonInterface
    {
        if ($value === null) {
            return null;
        }

        if ($value instanceof CarbonInterface) {
            return $value;
        }

        if ($value instanceof DateTimeInterface) {
            return \Carbon\Carbon::instance($value);
        }

        $trimmed = trim($value);
        if ($trimmed === '') {
            return null;
        }

        try {
            return \Carbon\Carbon::parse($trimmed);
        } catch (\Throwable) {
            return null;
        }
    }
}
