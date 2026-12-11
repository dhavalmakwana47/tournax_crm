<?php

declare(strict_types=1);

namespace App\Services\Tournament;

use Illuminate\Support\Carbon;
use Throwable;

final class TournamentCopilotScheduleNormalizer
{
    /**
     * @return array{registration_start: string, registration_end: string, start_date: string, end_date: string}
     */
    public function normalize(
        mixed $registrationStart,
        mixed $registrationEnd,
        mixed $startDate,
        mixed $endDate,
        ?string $anchor,
    ): array {
        $regStart = $this->parse($registrationStart);
        $regEnd = $this->parse($registrationEnd);
        $start = $this->parse($startDate);
        $end = $this->parse($endDate);

        if ($this->isOrdered($regStart, $regEnd, $start, $end)) {
            return $this->format($regStart, $regEnd, $start, $end);
        }

        return $this->synthesize($this->parse($anchor) ?? $start);
    }

    private function isOrdered(?Carbon $regStart, ?Carbon $regEnd, ?Carbon $start, ?Carbon $end): bool
    {
        if ($regStart === null || $regEnd === null || $start === null || $end === null) {
            return false;
        }

        return $regStart <= $regEnd && $regEnd <= $start && $start < $end;
    }

    /**
     * @return array{registration_start: string, registration_end: string, start_date: string, end_date: string}
     */
    private function synthesize(?Carbon $preferredStart): array
    {
        $schedule = (array) config('tournament_copilot.schedule', []);
        $start = ($preferredStart ?? Carbon::now()->addDays((int) ($schedule['lead_days'] ?? 3)))
            ->copy()
            ->setTime((int) ($schedule['start_hour'] ?? 18), 0);
        $end = $start->copy()->addDays((int) ($schedule['duration_days'] ?? 2))->setTime((int) ($schedule['end_hour'] ?? 22), 0);
        $regEnd = $start->copy()->subHours((int) ($schedule['close_before_hours'] ?? 2));
        $regStart = $regEnd->copy()->subDays((int) ($schedule['registration_days'] ?? 4))->setTime((int) ($schedule['registration_hour'] ?? 10), 0);

        return $this->format($regStart, $regEnd, $start, $end);
    }

    /**
     * @return array{registration_start: string, registration_end: string, start_date: string, end_date: string}
     */
    private function format(Carbon $regStart, Carbon $regEnd, Carbon $start, Carbon $end): array
    {
        $pattern = 'Y-m-d\TH:i';

        return [
            'registration_start' => $regStart->format($pattern),
            'registration_end' => $regEnd->format($pattern),
            'start_date' => $start->format($pattern),
            'end_date' => $end->format($pattern),
        ];
    }

    private function parse(mixed $value): ?Carbon
    {
        if (! is_string($value) || trim($value) === '') {
            return null;
        }

        try {
            return Carbon::parse($value);
        } catch (Throwable) {
            return null;
        }
    }
}
