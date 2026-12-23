<?php

declare(strict_types=1);

namespace App\Services\Scrim;

use App\Enums\ScrimSeriesStatus;
use App\Enums\ScrimSessionStatus;
use App\Exceptions\ScrimException;
use App\Models\ScrimSeries;
use App\Models\ScrimSession;
use App\Models\ScrimSlotTemplate;
use App\Services\PlanQuotaService;
use Carbon\Carbon;
use Carbon\CarbonPeriod;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

final class ScrimSessionScheduler
{
    public function __construct(
        private readonly PlanQuotaService $planQuotaService,
    ) {}

    /**
     * @return int Number of sessions created
     */
    public function generateUpcoming(int $horizonDays = 14): int
    {
        $created = 0;

        ScrimSeries::query()
            ->where('status', ScrimSeriesStatus::Active)
            ->with(['slotTemplates' => fn ($q) => $q->where('is_active', true)])
            ->chunkById(50, function (Collection $seriesList) use ($horizonDays, &$created): void {
                foreach ($seriesList as $series) {
                    $created += $this->generateForSeries($series, $horizonDays);
                }
            });

        return $created;
    }

    /**
     * @return int Number of sessions created
     */
    public function generateForSeries(ScrimSeries $series, int $horizonDays = 14): int
    {
        if ($series->status !== ScrimSeriesStatus::Active) {
            return 0;
        }

        $series->loadMissing(['slotTemplates' => fn ($q) => $q->where('is_active', true)]);

        $days = array_map('strtolower', (array) ($series->days_of_week ?? []));
        if ($days === []) {
            return 0;
        }

        $today = Carbon::today();
        $effectiveHorizonDays = $this->planQuotaService->getEffectiveScrimHorizonDays(
            (int) $series->created_by,
            $horizonDays,
        );
        $start = $series->start_date
            ? Carbon::parse($series->start_date)->startOfDay()->max($today)
            : $today->copy();
        $end = $today->copy()->addDays(max(1, $effectiveHorizonDays));

        if ($series->end_date !== null) {
            $seriesEnd = Carbon::parse($series->end_date)->startOfDay();
            if ($seriesEnd->lt($start)) {
                return 0;
            }
            $end = $end->min($seriesEnd);
        }

        if ($end->lt($start)) {
            return 0;
        }

        $created = 0;
        $period = CarbonPeriod::create($start, $end);

        foreach ($period as $date) {
            $dow = strtolower($date->format('D')); // mon, tue...
            if (! in_array($dow, $days, true)) {
                continue;
            }

            foreach ($series->slotTemplates as $slot) {
                if ($this->ensureSession($series, $slot, $date)) {
                    $created++;
                }
            }
        }

        return $created;
    }

    /**
     * Create a single session on a chosen date from an existing slot template
     * (ignores series days_of_week — for ad-hoc / make-up slots).
     */
    public function createSessionForDate(
        ScrimSeries $series,
        ScrimSlotTemplate $slot,
        Carbon|string $date,
    ): ScrimSession {
        if ((int) $slot->scrim_series_id !== (int) $series->id) {
            throw new ScrimException('Slot template does not belong to this series.');
        }

        if ($series->status === ScrimSeriesStatus::Closed) {
            throw new ScrimException('Cannot add sessions to a closed series.');
        }

        $day = $date instanceof Carbon ? $date->copy()->startOfDay() : Carbon::parse($date)->startOfDay();
        $this->planQuotaService->assertScrimSessionDateAllowed((int) $series->created_by, $day);

        $existing = ScrimSession::query()
            ->where('slot_template_id', $slot->id)
            ->whereDate('session_date', $day->toDateString())
            ->first();

        if ($existing !== null) {
            throw new ScrimException('A session for this slot already exists on '.$day->toDateString().'.');
        }

        return $this->createSessionRecord($series, $slot, $day);
    }

    /**
     * Create a one-off custom time slot + session for a specific date.
     * The template is marked inactive so bulk generate will not spawn it on other days.
     *
     * @param  array{
     *     label?: string|null,
     *     start_time: string,
     *     end_time: string,
     *     capacity?: int|null
     * }  $slotAttrs
     */
    public function createCustomSession(
        ScrimSeries $series,
        Carbon|string $date,
        array $slotAttrs,
    ): ScrimSession {
        if ($series->status === ScrimSeriesStatus::Closed) {
            throw new ScrimException('Cannot add sessions to a closed series.');
        }

        $day = $date instanceof Carbon ? $date->copy()->startOfDay() : Carbon::parse($date)->startOfDay();
        $this->planQuotaService->assertScrimSessionDateAllowed((int) $series->created_by, $day);

        return DB::transaction(function () use ($series, $day, $slotAttrs): ScrimSession {
            $sortOrder = (int) ($series->slotTemplates()->max('sort_order') ?? 0) + 1;
            $label = trim((string) ($slotAttrs['label'] ?? ''));
            if ($label === '') {
                $label = 'Custom '.$day->format('M j');
            }

            $slot = ScrimSlotTemplate::create([
                'scrim_series_id' => $series->id,
                'label' => $label,
                'start_time' => $slotAttrs['start_time'],
                'end_time' => $slotAttrs['end_time'],
                'capacity' => $slotAttrs['capacity'] ?? null,
                'sort_order' => $sortOrder,
                'is_active' => false,
            ]);

            return $this->createSessionRecord($series, $slot, $day)->load('slotTemplate');
        });
    }

    /**
     * Update an existing session's date/time/label/capacity.
     *
     * @param  array{
     *     session_date: string,
     *     label?: string|null,
     *     start_time: string,
     *     end_time: string,
     *     capacity?: int|null,
     *     booking_opens_at?: string|null,
     *     booking_closes_at?: string|null,
     *     reopen_booking?: bool
     * }  $data
     */
    public function updateSession(ScrimSession $session, array $data): ScrimSession
    {
        $session->loadMissing(['series', 'slotTemplate', 'matches']);

        if ($session->series === null) {
            throw new ScrimException('Session series not found.');
        }

        if ($session->status === ScrimSessionStatus::Cancelled) {
            throw new ScrimException('Cannot edit a cancelled session.');
        }

        $day = Carbon::parse($data['session_date'])->startOfDay();
        $previousDate = $session->session_date?->toDateString();
        if ($previousDate !== $day->toDateString()) {
            $this->planQuotaService->assertScrimSessionDateAllowed((int) $session->series->created_by, $day);
        }
        $startTime = $this->combineDateAndTime($day, (string) $data['start_time']);
        $endTime = $this->combineDateAndTime($day, (string) $data['end_time']);
        if ($endTime->lte($startTime)) {
            $endTime->addDay();
        }

        $slot = $session->slotTemplate;
        if ($slot === null) {
            throw new ScrimException('Session slot template not found.');
        }

        $conflict = ScrimSession::query()
            ->where('slot_template_id', $slot->id)
            ->whereDate('session_date', $day->toDateString())
            ->where('id', '!=', $session->id)
            ->exists();

        if ($conflict) {
            throw new ScrimException('Another session already uses this slot on '.$day->toDateString().'.');
        }

        return DB::transaction(function () use ($session, $slot, $day, $startTime, $endTime, $data): ScrimSession {
            $label = trim((string) ($data['label'] ?? ''));
            if ($label === '') {
                $label = $slot->label ?: ('Slot '.$startTime->format('g:i A'));
            }

            $slot->update([
                'label' => $label,
                'start_time' => $data['start_time'],
                'end_time' => $data['end_time'],
                'capacity' => array_key_exists('capacity', $data) ? $data['capacity'] : $slot->capacity,
            ]);

            $series = $session->series;
            $opensHours = max(0, (int) $series->booking_opens_hours_before);
            $closesMinutes = max(0, (int) $series->booking_closes_minutes_before);
            $startChanged = $session->starts_at === null || ! $session->starts_at->equalTo($startTime);

            // One-click reopen: keep booking open until session start.
            if (! empty($data['reopen_booking'])) {
                $bookingOpensAt = $session->booking_opens_at?->copy() ?? $startTime->copy()->subHours($opensHours);
                if ($bookingOpensAt->gt(now())) {
                    $bookingOpensAt = now();
                }
                $bookingClosesAt = $startTime->copy();
                if ($session->status !== ScrimSessionStatus::Open) {
                    $session->status = ScrimSessionStatus::Open;
                }
            } elseif (! empty($data['booking_opens_at']) || ! empty($data['booking_closes_at'])) {
                $bookingOpensAt = ! empty($data['booking_opens_at'])
                    ? Carbon::parse((string) $data['booking_opens_at'])
                    : ($session->booking_opens_at?->copy() ?? $startTime->copy()->subHours($opensHours));
                $bookingClosesAt = ! empty($data['booking_closes_at'])
                    ? Carbon::parse((string) $data['booking_closes_at'])
                    : ($session->booking_closes_at?->copy() ?? $startTime->copy()->subMinutes($closesMinutes));
            } elseif (! $startChanged && $session->booking_opens_at && $session->booking_closes_at) {
                // Keep a previously reopened / custom window when only label/capacity change.
                $bookingOpensAt = $session->booking_opens_at->copy();
                $bookingClosesAt = $session->booking_closes_at->copy();
            } else {
                $bookingOpensAt = $startTime->copy()->subHours($opensHours);
                $bookingClosesAt = $startTime->copy()->subMinutes($closesMinutes);
            }

            if ($bookingClosesAt->lt($bookingOpensAt)) {
                throw new ScrimException('Booking close time must be after booking open time.');
            }

            $session->fill([
                'session_date' => $day->toDateString(),
                'starts_at' => $startTime,
                'ends_at' => $endTime,
                'booking_opens_at' => $bookingOpensAt,
                'booking_closes_at' => $bookingClosesAt,
            ]);
            $session->save();

            // Keep unstarted matches aligned with the new session start.
            foreach ($session->matches as $match) {
                $status = $match->status instanceof \BackedEnum
                    ? $match->status->value
                    : (string) $match->status;
                if (in_array($status, ['completed', 'live', 'cancelled'], true)) {
                    continue;
                }
                $match->update(['scheduled_at' => $startTime]);
            }

            return $session->fresh(['slotTemplate', 'series', 'matches']);
        });
    }

    private function ensureSession(ScrimSeries $series, ScrimSlotTemplate $slot, Carbon $date): bool
    {
        $exists = ScrimSession::query()
            ->where('slot_template_id', $slot->id)
            ->whereDate('session_date', $date->toDateString())
            ->exists();

        if ($exists) {
            return false;
        }

        $this->createSessionRecord($series, $slot, $date);

        return true;
    }

    private function createSessionRecord(ScrimSeries $series, ScrimSlotTemplate $slot, Carbon $date): ScrimSession
    {
        $startTime = $this->combineDateAndTime($date, (string) $slot->start_time);
        $endTime = $this->combineDateAndTime($date, (string) $slot->end_time);
        if ($endTime->lte($startTime)) {
            $endTime->addDay();
        }

        $opensHours = max(0, (int) $series->booking_opens_hours_before);
        $closesMinutes = max(0, (int) $series->booking_closes_minutes_before);

        return ScrimSession::create([
            'scrim_series_id' => $series->id,
            'slot_template_id' => $slot->id,
            'session_date' => $date->toDateString(),
            'status' => ScrimSessionStatus::Open,
            'booking_opens_at' => $startTime->copy()->subHours($opensHours),
            'booking_closes_at' => $startTime->copy()->subMinutes($closesMinutes),
            'starts_at' => $startTime,
            'ends_at' => $endTime,
        ]);
    }

    private function combineDateAndTime(Carbon $date, string $time): Carbon
    {
        $time = strlen($time) === 5 ? $time.':00' : $time;

        return Carbon::parse($date->toDateString().' '.$time);
    }
}
