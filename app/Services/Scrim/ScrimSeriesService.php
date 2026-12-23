<?php

declare(strict_types=1);

namespace App\Services\Scrim;

use App\Enums\ScrimSeriesStatus;
use App\Exceptions\ScrimException;
use App\Models\ScrimSeries;
use App\Models\ScrimSlotTemplate;
use App\Services\PlanQuotaService;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\DB;

final class ScrimSeriesService
{
    public function __construct(
        private readonly PlanQuotaService $planQuotaService,
        private readonly ScrimSessionScheduler $scheduler,
    ) {}

    /**
     * @param  array<string, mixed>  $data
     * @param  list<array<string, mixed>>  $slots
     */
    public function create(int $organizerId, array $data, array $slots = []): ScrimSeries
    {
        $this->planQuotaService->assertCanCreateScrimSeries($organizerId);

        return DB::transaction(function () use ($organizerId, $data, $slots): ScrimSeries {
            $series = ScrimSeries::create([
                'game_id' => (int) $data['game_id'],
                'created_by' => $organizerId,
                'name' => trim((string) $data['name']),
                'description' => $this->nullableText($data['description'] ?? null),
                'whatsapp_number' => \App\Traits\HasWhatsAppNumber::normalizeWhatsAppInput($data['whatsapp_number'] ?? null),
                'mode' => $data['mode'] ?? 'squad',
                'status' => ScrimSeriesStatus::Draft,
                'start_date' => $this->nullableDate($data['start_date'] ?? null),
                'end_date' => $this->nullableDate($data['end_date'] ?? null),
                'days_of_week' => $this->normalizeDays($data['days_of_week'] ?? []),
                'matches_per_session' => (int) ($data['matches_per_session'] ?? 3),
                'max_teams_per_slot' => (int) ($data['max_teams_per_slot'] ?? 16),
                'max_players_per_team' => (int) ($data['max_players_per_team'] ?? 4),
                'points_system_id' => $data['points_system_id'] ?? null,
                'auto_confirm_bookings' => (bool) ($data['auto_confirm_bookings'] ?? false),
                'booking_opens_hours_before' => (int) ($data['booking_opens_hours_before'] ?? 24),
                'booking_closes_minutes_before' => (int) ($data['booking_closes_minutes_before'] ?? 30),
            ]);

            $this->syncSlots($series, $slots);

            return $series->fresh(['game', 'slotTemplates', 'pointSystem']);
        });
    }

    /**
     * @param  array<string, mixed>  $data
     * @param  list<array<string, mixed>>|null  $slots
     */
    public function update(ScrimSeries $series, array $data, ?array $slots = null): ScrimSeries
    {
        return DB::transaction(function () use ($series, $data, $slots): ScrimSeries {
            $series->fill([
                'game_id' => array_key_exists('game_id', $data) ? (int) $data['game_id'] : $series->game_id,
                'name' => array_key_exists('name', $data) ? trim((string) $data['name']) : $series->name,
                'description' => array_key_exists('description', $data)
                    ? $this->nullableText($data['description'])
                    : $series->description,
                'whatsapp_number' => array_key_exists('whatsapp_number', $data)
                    ? \App\Traits\HasWhatsAppNumber::normalizeWhatsAppInput($data['whatsapp_number'])
                    : $series->whatsapp_number,
                'mode' => $data['mode'] ?? $series->mode,
                'start_date' => array_key_exists('start_date', $data)
                    ? $this->nullableDate($data['start_date'])
                    : $series->start_date,
                'end_date' => array_key_exists('end_date', $data)
                    ? $this->nullableDate($data['end_date'])
                    : $series->end_date,
                'days_of_week' => array_key_exists('days_of_week', $data)
                    ? $this->normalizeDays($data['days_of_week'] ?? [])
                    : $series->days_of_week,
                'matches_per_session' => array_key_exists('matches_per_session', $data)
                    ? (int) $data['matches_per_session']
                    : $series->matches_per_session,
                'max_teams_per_slot' => array_key_exists('max_teams_per_slot', $data)
                    ? (int) $data['max_teams_per_slot']
                    : $series->max_teams_per_slot,
                'max_players_per_team' => array_key_exists('max_players_per_team', $data)
                    ? (int) $data['max_players_per_team']
                    : $series->max_players_per_team,
                'points_system_id' => array_key_exists('points_system_id', $data)
                    ? $data['points_system_id']
                    : $series->points_system_id,
                'auto_confirm_bookings' => array_key_exists('auto_confirm_bookings', $data)
                    ? (bool) $data['auto_confirm_bookings']
                    : $series->auto_confirm_bookings,
                'booking_opens_hours_before' => array_key_exists('booking_opens_hours_before', $data)
                    ? (int) $data['booking_opens_hours_before']
                    : $series->booking_opens_hours_before,
                'booking_closes_minutes_before' => array_key_exists('booking_closes_minutes_before', $data)
                    ? (int) $data['booking_closes_minutes_before']
                    : $series->booking_closes_minutes_before,
            ])->save();

            if ($slots !== null) {
                $this->syncSlots($series, $slots);
            }

            return $series->fresh(['game', 'slotTemplates', 'pointSystem']);
        });
    }

    public function activate(ScrimSeries $series, int $horizonDays = 14): ScrimSeries
    {
        if ($series->slotTemplates()->where('is_active', true)->count() === 0) {
            throw new ScrimException('Add at least one active time slot before activating.');
        }

        if ($series->days_of_week === [] || $series->days_of_week === null) {
            throw new ScrimException('Configure at least one weekday before activating.');
        }

        $this->planQuotaService->assertCanActivateScrimSeries((int) $series->created_by, $series);

        $series->update(['status' => ScrimSeriesStatus::Active]);
        $this->scheduler->generateForSeries($series->fresh(['slotTemplates']), $horizonDays);

        return $series->fresh(['game', 'slotTemplates', 'pointSystem']);
    }

    public function pause(ScrimSeries $series): ScrimSeries
    {
        if ($series->status !== ScrimSeriesStatus::Active) {
            throw new ScrimException('Only active series can be paused.');
        }

        $series->update(['status' => ScrimSeriesStatus::Paused]);

        return $series->fresh();
    }

    public function close(ScrimSeries $series): ScrimSeries
    {
        $series->update([
            'status' => ScrimSeriesStatus::Closed,
            'end_date' => $series->end_date ?? now()->toDateString(),
        ]);

        return $series->fresh();
    }

    public function findOwnedOrFail(int $seriesId, int $organizerId): ScrimSeries
    {
        $series = ScrimSeries::with(['game', 'slotTemplates', 'pointSystem'])->findOrFail($seriesId);

        if ((int) $series->created_by !== $organizerId) {
            throw new ScrimException('Unauthorized access to this scrim series.', 403);
        }

        return $series;
    }

    /**
     * @return LengthAwarePaginator<int, ScrimSeries>
     */
    public function listForOrganizer(int $organizerId, ?string $status = null, int $perPage = 12): LengthAwarePaginator
    {
        $query = ScrimSeries::query()
            ->with(['game', 'slotTemplates'])
            ->withCount([
                'sessions',
                'slotTemplates',
                'bookings as pending_requests_count' => fn ($q) => $q->whereIn(
                    'scrim_bookings.status',
                    [
                        \App\Enums\ScrimBookingStatus::Pending->value,
                        \App\Enums\ScrimBookingStatus::Waitlisted->value,
                    ],
                ),
            ])
            ->where('created_by', $organizerId)
            ->orderByDesc('pending_requests_count')
            ->orderByDesc('updated_at');

        if ($status !== null && $status !== '' && $status !== 'all') {
            $query->where('status', $status);
        }

        return $query->paginate($perPage)->withQueryString();
    }

    /**
     * @return array<string, int>
     */
    public function statusCounts(int $organizerId): array
    {
        $rows = ScrimSeries::query()
            ->where('created_by', $organizerId)
            ->selectRaw('status, COUNT(*) as aggregate')
            ->groupBy('status')
            ->pluck('aggregate', 'status');

        $counts = ['all' => 0];
        foreach (ScrimSeriesStatus::cases() as $case) {
            $counts[$case->value] = (int) ($rows[$case->value] ?? 0);
            $counts['all'] += $counts[$case->value];
        }

        return $counts;
    }

    /**
     * @param  list<array<string, mixed>>  $slots
     */
    private function syncSlots(ScrimSeries $series, array $slots): void
    {
        $keptIds = [];

        foreach (array_values($slots) as $index => $slot) {
            $payload = [
                'label' => isset($slot['label']) ? trim((string) $slot['label']) : null,
                'start_time' => $slot['start_time'],
                'end_time' => $slot['end_time'],
                'capacity' => isset($slot['capacity']) && $slot['capacity'] !== ''
                    ? (int) $slot['capacity']
                    : null,
                'sort_order' => (int) ($slot['sort_order'] ?? $index),
                'is_active' => array_key_exists('is_active', $slot) ? (bool) $slot['is_active'] : true,
            ];

            if (! empty($slot['id'])) {
                /** @var ScrimSlotTemplate|null $existing */
                $existing = $series->slotTemplates()->whereKey((int) $slot['id'])->first();
                if ($existing !== null) {
                    $existing->update($payload);
                    $keptIds[] = $existing->id;
                    continue;
                }
            }

            $created = $series->slotTemplates()->create($payload);
            $keptIds[] = $created->id;
        }

        $orphanQuery = $series->slotTemplates();
        if ($keptIds !== []) {
            $orphanQuery->whereNotIn('id', $keptIds);
        }

        // Never cascade-delete templates that still have sessions (custom one-offs, etc.).
        // Deactivate them instead so bulk generate will not recreate weekday copies.
        $orphans = $orphanQuery->withCount('sessions')->get();
        foreach ($orphans as $template) {
            if ((int) $template->sessions_count > 0) {
                if ($template->is_active) {
                    $template->update(['is_active' => false]);
                }
                continue;
            }

            $template->delete();
        }
    }

    /**
     * @param  mixed  $days
     * @return list<string>
     */
    private function normalizeDays(mixed $days): array
    {
        if (! is_array($days)) {
            return [];
        }

        $allowed = ['mon', 'tue', 'wed', 'thu', 'fri', 'sat', 'sun'];
        $normalized = [];

        foreach ($days as $day) {
            $value = strtolower(trim((string) $day));
            if (in_array($value, $allowed, true) && ! in_array($value, $normalized, true)) {
                $normalized[] = $value;
            }
        }

        return $normalized;
    }

    private function nullableDate(mixed $value): ?string
    {
        if ($value === null) {
            return null;
        }

        $trimmed = trim((string) $value);

        return $trimmed === '' ? null : $trimmed;
    }

    private function nullableText(mixed $value): ?string
    {
        if ($value === null) {
            return null;
        }

        $trimmed = trim((string) $value);

        return $trimmed === '' ? null : $trimmed;
    }
}
